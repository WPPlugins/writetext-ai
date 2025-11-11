/* jshint -W065 */
/* jshint -W117 */
/* jshint -W119 */
/* jshint -W069 */
/* jshint -W024 */
/* jshint -W062 */
/* jshint -W116 */
/* jshint -W004 */

jQuery(document).ready(function( $ ){
    window.WTAStreamConnected = false;
    window.wtaStreamData = [];
    window.wtaStreamQueueData = [];

    var wtaStream = function(){
        var connection = null;
        var disconnected = false;
        var accessToken = WTAI_STREAMING_OBJ.accessToken;
        var currentUserEmail = WTAI_STREAMING_OBJ.userEmail;
        var retryReconnectAttempt = 0;
        var enableMaxRetryAttempt = false;
        var autoReconnect = true; // Disable auto reconnect !!
        var maxRetryAttempt = 10;
        var enableStreamingDebug = WTAI_STREAMING_OBJ.enableStreamingDebug;
        var streamDebugField = WTAI_STREAMING_OBJ.streamDebugField;
        var countArray = [];
        var recordedCountArray = [];
        var recordedPartialTextArray = [];
        var recordedDataArray = [];
        var stopTagFlagArray = [];
        var entitiesEncoded = {
            '&lt;': '<',
            '&gt;': '>',
            '&amp;': '&',
            '&quot;': '"',
            '&#39;': '\''
        };
        var reservedTags = [
            'ul', 'li', 'ol', 'p', 'blockquote', 'strong','em','pre', 'del', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'a', 'span', 'u', 'hr', 'br', '!--more--'
        ];
        var  timerId;
        
        var init = function(){
            connectTostream();
            initCountArray();
        };

        var maybeReconnect = function(){
            if( true === disconnected && null !== connection && 'Connected' !== connection.connectionState && 'Connecting' !== connection.connectionState ){                
                console.log('maybeReconnect');

                connectTostream();
                //connection.start();
            }            
        };

        function connectTostream(){
            connection = new signalR.HubConnectionBuilder().withUrl( WTAI_STREAMING_OBJ.connectionBaseURL + 'text/hub/notification', { accessTokenFactory: () => accessToken }).build();
            connection.start()
            .then(() => onConnected(connection))
            .catch(error => onConnectionError(error));

            bindConnectionMessageGenerate(connection);

            window.wtaStreamData = [];
            window.wtaStreamQueueData = [];
        }

        function onConnected(connection) {
            console.log('connection started');

            if( '1' === enableStreamingDebug ){
                console.log('connection started');
            }
            
            if( 'Connected' === connection.connectionState ){            
                connection.send('broadcastMessage', '_SYSTEM_', 'Connected');
        
                window.WTAStreamConnected = true;

                if( $('.api-connection-dot').length ){
                    $('.api-connection-dot').removeClass('connected');
                    $('.api-connection-dot').removeClass('disconnected');
                    $('.api-connection-dot').addClass('connected');

                    $('.api-connection-dot').attr('title', WTAI_STREAMING_OBJ.connectedText);
                }
            }

            if( disconnected ){
                $(document).trigger('wtaStreamingConnected');
            }

            disconnected = false;
        }

        function onConnectionError(error) {
            if (error && error.message) {
                console.error(error.message);
                if( error.statusCode == 401 ){
                    getNewToken();
                    return; // bypass the rest of the function and only attempt connection once we get a new token.
                }
            }

            disconnected = true;
            
            window.WTAStreamConnected = false;
            window.wtaStreamData = [];
            window.wtaStreamQueueData = [];

            if( $('.api-connection-dot').length ){
                $('.api-connection-dot').removeClass('connected');
                $('.api-connection-dot').removeClass('disconnected');
                $('.api-connection-dot').addClass('disconnected');

                $('.api-connection-dot').attr('title', WTAI_STREAMING_OBJ.disconnectedText);
            }

            if( autoReconnect ){                
                var doConnect = true;
                if( enableMaxRetryAttempt ){            
                    if( retryReconnectAttempt >= maxRetryAttempt ){
                        doConnect = false;
                    }
                }

                if( doConnect ){
                    if( 0 === retryReconnectAttempt ){
                        connectTostream();
                    }
                    else{
                        setTimeout(function() {
                            connectTostream(); //lets attempt to connect every 1 seconds
                        }, 1000);
                    }

                    retryReconnectAttempt++;
                } 
            }
        }

        function getNewToken(){
            var wtai_nonce = WTAI_STREAMING_OBJ.ajaxNonce;

            // Ajax call to update the product research enabled.
            $.ajax({
                url: WTAI_STREAMING_OBJ.ajax_url,
                type: 'POST',
                data: {
                    action: 'wtai_get_new_token',
                    wtai_nonce: wtai_nonce,
                },
                success: function(response){
                    if( response.success == 1 ){
                        accessToken = response.web_token;
                        
                        WTAI_STREAMING_OBJ.accessToken = accessToken;
                        connectTostream();
                    }
                },
                error: function(error){
                    console.log(error);
                }
            });
        }

        function createMessageEntry(encodedName, encodedMsg) {
            encodedMsg = jQuery.parseJSON( encodedMsg );
    
            var entry = {
                'encodedName' : encodedName,
                'encodedMsg' : encodedMsg
            };
    
            return entry;
        }

        function getFieldType( field, generation_type ){
            if( generation_type == 'Category' ){
                if( field == 'page_title' ){
                    field = 'category_page_title';
                }
                if( field == 'page_description' ){
                    field = 'category_page_description';
                }
                if( field == 'open_graph' ){
                    field = 'category_open_graph';
                }
            }

            var textType = '';
            switch( field ){
                case 'page_title':
                    textType = 'page title';
                break;
                case 'category_page_title':
                    textType = 'category page title';
                break;
                case 'page_description':
                    textType = 'page description';
                break;
                case 'category_page_description':
                    textType = 'category page description';
                break;
                case 'category_description':
                    textType = 'category description';
                break;
                case 'product_description':
                    textType = 'product description';
                break;
                case 'product_excerpt':
                    textType = 'excerpt';
                break;
                case 'open_graph':
                    textType = 'open graph text';
                break;
                case 'category_open_graph':
                    textType = 'category open graph text';
                break;
                case 'image':
                    textType = 'image';
                break;
                case 'alt_text':
                    textType = 'alt text';
                break;
            }
    
            return textType;
        }

        function getFieldTypeID( field ){
            var textType = '';
            switch( field ){
                case 'page title':
                    textType = 'page_title';
                break;
                case 'category page title':
                    textType = 'page_title';
                break;
                case 'page description':
                    textType = 'page_description';
                break;
                case 'category page description':
                    textType = 'page_description';
                break;
                case 'category description':
                    textType = 'category_description';
                break;
                case 'product description':
                case 'description':
                    textType = 'product_description';
                break;
                case 'excerpt':
                    textType = 'product_excerpt';
                break;
                case 'open graph text':
                    textType = 'open_graph';
                break;
                case 'category open graph text':
                    textType = 'open_graph';
                break;
                case 'image':
                    textType = 'image';
                break;
                case 'alt text':
                    textType = 'alt_text';
                break;
            }
    
            return textType;
        }

        function bindConnectionMessageGenerate(connection) {
            if( connection === null ){
                //bypass
            }            
    
            var messageCallback = function (name, message) {
                if (!message) return;
    
                var encodedName = name;
                var encodedMsg = message.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                var messageEntry = createMessageEntry(encodedName, encodedMsg);

                var streamType = messageEntry.encodedMsg.type;
                var streamSubType = messageEntry.encodedMsg.subType;
                var streamFieldType = messageEntry.encodedMsg.field;
                var streamStop = messageEntry.encodedMsg.stop;
                var streamPartialText = messageEntry.encodedMsg.partialText;
                var streamRecordId = messageEntry.encodedMsg.recordId;
                var streamStoreId = messageEntry.encodedMsg.storeId;
                var streamIndex = messageEntry.encodedMsg.index;
                var streamGenerationType = messageEntry.encodedMsg.generationType;
                var streamRecordTypeAPI = messageEntry.encodedMsg.recordType;
                var streamRecordType = 'product';
                
                if( streamRecordTypeAPI == 'Category' ){
                    streamRecordType = 'category';
                }

                var streamGenerationTypeParsed = 'product';
                if( streamGenerationType == 'Category' ){
                    streamGenerationTypeParsed = 'category';
                }

                var current_record_type = $('#wtai-record-type').val();

                var streamFieldTypeID = getFieldTypeID( streamFieldType );

                messageEntry.encodedMsg.streamFieldTypeID = streamFieldTypeID;

                var streamData = window.wtaStreamData;     

                var enableStreamingDebug = '1';

                if( streamType == '0' ){         
                    if( enableStreamingDebug == '1' ){                    
                        console.log( 'single generate text > ' + streamFieldTypeID );
                        console.log( messageEntry );
                    }

                    var match_stream_field = false;
                    if( streamData[streamFieldTypeID] ){
                        match_stream_field = true;
                    }
                                                    
                    if( streamData && streamFieldTypeID && match_stream_field && current_record_type == streamGenerationTypeParsed ){
                        var eventInfo = streamData[streamFieldTypeID];
                        
                        var eventData = eventInfo.data;
                        var elemId = eventInfo.elemId;
                        var productId = eventData.product_id;
                        var field = eventInfo.type;
                        var fieldType = getFieldType( field, streamGenerationType );

                        if( 'Category' == streamGenerationType ){
                            productId = eventData.category_id;
                        }
            
                        if( streamType == 0 && streamFieldType == fieldType && productId == streamRecordId && WTAI_STREAMING_OBJ.storeID == streamStoreId ){

                            if( streamPartialText !== null && streamIndex !== null ){   

                                //streamPartialText = stripExcludedTags( streamPartialText );                                      
                                //streamPartialText = maybeDecodePartialText( streamPartialText );

                                if( streamPartialText == ' ' ){
                                    streamPartialText = '&nbsp;';
                                }

                                //record partialtext so that if the index was interchanged, we can fetch the proper text
                                recordedCountArray[streamFieldTypeID][streamIndex] = streamPartialText;
                                
                                recordedDataArray[streamFieldTypeID][streamIndex] = {
                                    eventInfo : eventInfo, 
                                    messageEntry : messageEntry,
                                    elemId : elemId
                                };

                                var textIndex = parseInt( countArray[streamFieldTypeID] );

                                var doType = true;
                                if( textIndex != streamIndex ){
                                    if( recordedCountArray[streamFieldTypeID][textIndex] !== undefined ){
                                        //lets assigned previously streamed text
                                        streamPartialText = recordedCountArray[streamFieldTypeID][textIndex];

                                        if( streamFieldTypeID == streamDebugField && enableStreamingDebug == '1' ){
                                            //console.log( 'ADVANCED OR LATE? ' + streamFieldTypeID + ' >> ' + streamIndex + ' >> ' + textIndex + ' >> ' + streamPartialText );
                                        }
                                    }
                                    else{
                                        doType = false;

                                        if( streamFieldTypeID == streamDebugField && enableStreamingDebug == '1' ){
                                            //console.log( 'NOT MATCH? ' + streamFieldTypeID + ' >> ' + streamIndex + ' >> ' + textIndex + ' >> ' + streamPartialText );
                                        }
                                    }
                                }

                                recordedPartialTextArray[streamFieldTypeID][streamIndex] = streamPartialText;

                                if( doType ){    
                                    if( streamFieldTypeID == streamDebugField && enableStreamingDebug == '1' ){
                                        //console.log( streamFieldTypeID + ' >> ' + streamIndex + ' >> ' + textIndex + ' >> ' + streamPartialText );
                                    }

                                    if( streamIndex == 0 ){
                                        //console.log('START **************** ' + streamFieldTypeID );

                                        $(document).trigger('wtaGenerateTextStart', eventInfo, messageEntry);
                                    }

                                    if( streamPartialText !== null && streamIndex !== null && streamStop == false ){
                                        //write text
                                        if( streamPartialText == '&nbsp;' && streamFieldTypeID == streamDebugField && enableStreamingDebug == '1' ){
                                            //console.log('type space ' + streamPartialText);
                                        }

                                        var streamPartialTextParsed = maybeEncodePartialText( streamPartialText ); 
                                        
                                        var prevPartialText = '';
                                        if( streamIndex > 0 ){
                                            prevPartialText = recordedPartialTextArray[streamFieldTypeID][streamIndex - 1];
                                            prevPartialText = maybeEncodePartialText( prevPartialText ); 
                                        }
                                        
                                        var openFound = false;
                                        var closeFound = false;
                                        if( streamFieldTypeID == 'product_description' || streamFieldTypeID == 'product_excerpt' || streamFieldTypeID == 'category_description' ){      
                                            if( />|&gt;|> &nbsp;/.test(prevPartialText) == true && /<|&lt;|&nbsp;</.test(prevPartialText) == false ){
                                                closeFound = true;
                                            }

                                            if( /<|&lt;|&nbsp;</.test(streamPartialTextParsed) == true
                                            ){
                                                openFound = true;
                                            }         
                                        }

                                        if( openFound ){
                                            stopTagFlagArray[streamFieldTypeID] = true;
                                        }
                                        else{
                                            if( stopTagFlagArray[streamFieldTypeID] == true ){
                                                if( closeFound == true ){
                                                    stopTagFlagArray[streamFieldTypeID] = false;
                                                }
                                                else{
                                                    stopTagFlagArray[streamFieldTypeID] = true;
                                                }
                                            }
                                            else{
                                                stopTagFlagArray[streamFieldTypeID] = false;
                                            }
                                        }

                                        var doWrite = true;
                                        if( stopTagFlagArray[streamFieldTypeID] == true ){
                                            doWrite = false;

                                            if( openFound == false && />|&gt;|> &nbsp;/.test(streamPartialTextParsed) == true ){
                                                doWrite = true;

                                                streamPartialText = streamPartialText.replace(/> &nbsp;/g, '');
                                                streamPartialText = streamPartialText.replace(/>/g, '');
                                            }

                                            if( openFound ){
                                                var streamPartialTextParts = streamPartialText.split('');
                                                var textBeforeOpen = '';
                                                for( var p = 0; p < streamPartialTextParts.length; p++ ){
                                                    if( streamPartialTextParts[p] == '<' ){
                                                        break;
                                                    }

                                                    textBeforeOpen += streamPartialTextParts[p];
                                                }

                                                if( textBeforeOpen != '' && textBeforeOpen != '&nbsp;' && ! isReservedTag( textBeforeOpen ) ){
                                                    textBeforeOpen = textBeforeOpen.replace(/>/g, '');
                                                    
                                                    writeText( textBeforeOpen, elemId, streamFieldTypeID );
                                                }

                                                //console.log("open parts: " + textBeforeOpen + " | " + streamPartialTextParts );
                                            }
                                        }
                                        else{
                                            if( isReservedTag( streamPartialText ) ){
                                                doWrite = false;
                                            }
                                        }
                                        
                                        //console.log(streamFieldTypeID + ": stream partial encode: " + streamPartialTextParsed + " | PREV: " + prevPartialText + " | openfound: " + openFound + " | closefound: " + closeFound + " | do write: " + doWrite );

                                        //console.log("current partial text : " + origstreamPartialText + " | prev text : " + prevPartialText +  " | do write : " + doWrite);

                                        if( $('.wtai-global-loader').hasClass('wtai-is-active') == false ){
                                            $('.wtai-global-loader').addClass('wtai-is-active');
                                            $('.wtai-ai-logo').addClass('wtai-hide');
                                        }

                                        if( doWrite ){
                                            //console.log("WRITE: current partial text : " + streamPartialText + " | "  + streamPartialTextParsed + " | prev text : " + prevPartialText +  " | do write : " + doWrite);
                                            if( streamFieldTypeID == 'product_description' || streamFieldTypeID == 'product_excerpt' || streamFieldTypeID == 'category_description' ){ 
                                                streamPartialText = streamPartialText.replace(/>/g, '');
                                            }

                                            writeText( streamPartialText, elemId, streamFieldTypeID );                                            
                                            
                                            $(document).trigger('wtaGenerateTextProcessing', eventInfo, messageEntry);
                                        }
                                    }

                                    //record current index so we can have a sequential indexing of text
                                    countArray[streamFieldTypeID] = textIndex + 1;
                                }                                        
                            }

                            if( streamStop == true ){
                                var lastTypeIndex = parseInt( countArray[streamFieldTypeID] ) - 1;
                                var maxTypeIndex = recordedCountArray[streamFieldTypeID].length - 1;

                                //lets type skipped texts at the end
                                if( lastTypeIndex < maxTypeIndex ){
                                    for( var b = lastTypeIndex; b <= maxTypeIndex; b++ ){
                                        if( recordedCountArray[streamFieldTypeID][b] !== undefined ){
                                            var bStreamPartialText = recordedCountArray[streamFieldTypeID][b];
                                            var bElemID = recordedDataArray[streamFieldTypeID][b].elemId;
                                            var bEventInfo = recordedDataArray[streamFieldTypeID][b].eventInfo;
                                            var bMessageEntry = recordedDataArray[streamFieldTypeID][b].messageEntry;

                                            var bPrevPartialText = '';
                                            if( b > 0 ){
                                                bPrevPartialText = recordedPartialTextArray[streamFieldTypeID][b - 1];
                                                bPrevPartialText = maybeEncodePartialText( bPrevPartialText ); 
                                            }

                                            var bOrigstreamPartialText = bStreamPartialText;
                                            bOrigstreamPartialText = maybeEncodePartialText( bOrigstreamPartialText ); 

                                            var openFound = false;
                                            var closeFound = false;
                                            if( streamFieldTypeID == 'product_description' || streamFieldTypeID == 'product_excerpt' || streamFieldTypeID == 'category_description' ){      
                                                if( />|&gt;|> &nbsp;/.test(bPrevPartialText) == true && /<|&lt;|&nbsp;</.test(bPrevPartialText) == false ){
                                                    closeFound = true;
                                                }

                                                if( /<|&lt;|&nbsp;</.test(bOrigstreamPartialText) == true
                                                ){
                                                    openFound = true;
                                                }         
                                            }

                                            if( openFound ){
                                                stopTagFlagArray[streamFieldTypeID] = true;
                                            }
                                            else{
                                                if( stopTagFlagArray[streamFieldTypeID] == true ){
                                                    if( closeFound == true ){
                                                        stopTagFlagArray[streamFieldTypeID] = false;
                                                    }
                                                    else{
                                                        stopTagFlagArray[streamFieldTypeID] = true;
                                                    }
                                                }
                                                else{
                                                    stopTagFlagArray[streamFieldTypeID] = false;
                                                }
                                            }

                                            var doWrite = true;
                                            if( stopTagFlagArray[streamFieldTypeID] == true ){
                                                doWrite = false;           
                                                
                                                if( openFound == false && />|&gt;|> &nbsp;/.test(bStreamPartialText) == true){
                                                    doWrite = true;

                                                    bStreamPartialText = bStreamPartialText.replace(/> &nbsp;/g, '');
                                                    bStreamPartialText = bStreamPartialText.replace(/>/g, '');
                                                }

                                                if( openFound ){
                                                    var bStreamPartialTextParts = bStreamPartialText.split('');
                                                    var bTextBeforeOpen = '';
                                                    for( var p = 0; p < bStreamPartialTextParts.length; p++ ){
                                                        if( bStreamPartialTextParts[p] == '<' ){
                                                            break;
                                                        }
    
                                                        bTextBeforeOpen += bStreamPartialTextParts[p];
                                                    }
    
                                                    if( bTextBeforeOpen != '' && bTextBeforeOpen != '&nbsp;' && ! isReservedTag( bTextBeforeOpen ) ){
                                                        bTextBeforeOpen = bTextBeforeOpen.replace(/>/g, '');

                                                        writeText( bTextBeforeOpen, bElemID, streamFieldTypeID );
                                                    }
                                                    //console.log("SS open parts: " + bTextBeforeOpen + " | " + bStreamPartialTextParts );
                                                }
                                            }
                                            else{
                                                if( isReservedTag( bStreamPartialText ) ){
                                                    doWrite = false;
                                                }
                                            }

                                            //console.log("SS: " + streamFieldTypeID + ": stream partial encode: " + bStreamPartialText + " | PREV: " + bPrevPartialText + " | openfound: " + openFound + " | closefound: " + closeFound + " | do write: " + doWrite );

                                            //console.log("SPILLED COFFEE :D | current partial text : " + bOrigstreamPartialText + " | prev text : " + bPrevPartialText +  " | do write : " + doWrite);

                                            if( $('.wtai-global-loader').hasClass('wtai-is-active') == false ){
                                                $('.wtai-global-loader').addClass('wtai-is-active');
                                                $('.wtai-ai-logo').addClass('wtai-hide');
                                            }

                                            if( doWrite ){
                                                //console.log("WRITE SPILLED COFFEE :D | current partial text : " + bStreamPartialText + " | " + bOrigstreamPartialText + " | prev text : " + bPrevPartialText +  " | do write : " + doWrite);
                                                if( streamFieldTypeID == 'product_description' || streamFieldTypeID == 'product_excerpt' || streamFieldTypeID == 'category_description' ){    
                                                    bStreamPartialText = bStreamPartialText.replace(/>/g, '');
                                                }

                                                writeText( bStreamPartialText, bElemID, streamFieldTypeID );
                                            
                                                $(document).trigger('wtaGenerateTextProcessing', bEventInfo, bMessageEntry);
                                            }

                                            if( streamFieldTypeID == 'page_title' && enableStreamingDebug == '1' ){
                                                //console.log('write this: ' + b + ' >> ' + bStreamPartialText);
                                            }
                                        }
                                    }
                                }

                                if( streamFieldTypeID == streamDebugField && enableStreamingDebug == '1' ){
                                    //console.log('stream array: ' + streamFieldTypeID);
                                    //console.log('lastTypeIndex: ' + lastTypeIndex + ' || ' + maxTypeIndex);
                                    //console.log(recordedCountArray[streamFieldTypeID]);
                                    //console.log(countArray[streamFieldTypeID]);
                                }

                                //lets reset the stream once done
                                countArray[streamFieldTypeID] = 0;
                                recordedCountArray[streamFieldTypeID] = [];
                                recordedPartialTextArray[streamFieldTypeID] = [];
                                recordedDataArray[streamFieldTypeID] = [];
                                stopTagFlagArray[streamFieldTypeID] = false;

                                //moved this to type 2 loop
                                //$(document).trigger('wtaGenerateTextStop', eventInfo, messageEntry);
                            }
                        }
                    }
                    else{
                        //console.log( 'stream type 0 else > ' + current_record_type + ' >> ' + streamGenerationTypeParsed + ' >> ' + streamRecordId + ' >> ' + WTAI_STREAMING_OBJ.storeID + ' >> ' + streamStoreId );
                        //listen if someone else is generating this product, we must disable the generate button
                        if( current_record_type == streamGenerationTypeParsed && streamRecordId && WTAI_STREAMING_OBJ.storeID == streamStoreId ){
                            $(document).trigger('wtaGenerateTextOthers', messageEntry);

                            //console.log("other product is streaming " + streamRecordId + " " + streamFieldTypeID );
                            if( enableStreamingDebug == '1' ){
                                //console.log("other product is streaming " + streamRecordId + " " + streamFieldTypeID );
                            }
                        }
                    }
                }
                else if( streamType == '1' ){
                    if( enableStreamingDebug == '1' ){
                        //console.log( 'start bulk generate text' );
                        //console.log( messageEntry );
                    }

                    var requestID = messageEntry.encodedMsg.id;    

                    var requestStatus = messageEntry.encodedMsg.status;    
                    var completed = messageEntry.encodedMsg.completed;    
                    
                    var is_doing_single_generate = false;
                    if( $('#wtai-edit-post-id').length > 0 && $('#wtai-edit-post-id').val() != '' ){
                        is_doing_single_generate = true;
                    }

                    console.log( 'start bulk generate text ' + requestID + ' > streamSubType: ' + streamSubType + ' > current_record_type: ' + current_record_type + ' > streamGenerationType: ' + streamRecordType );
                    console.log( messageEntry );

                    if( streamSubType == '3' ){
                        console.log('skipped, doing bulk transfer');
                        displayBulkTransferNotification( messageEntry );
                    } else {
                        // Check if the requestID has "KeywordOptimizationRefresh", then bypass the bulk generate counts.
                        if( requestID.includes('KeywordOptimizationRefresh') ){
                            console.log('skipped, doing refresh KO');
                            if( is_doing_single_generate && requestStatus == 'Completed' ){   
                                $(document).trigger('wtaSingleRefreshKOSingleText', { recordId: $('#wtai-edit-post-id').val(), recordType: $('#wtai-record-type').val() });

                            }
                        } else {
                            if( current_record_type == streamRecordType && ( streamSubType == '0' || streamSubType == '1' || streamSubType == '2' ) ){
                                if( messageEntry.encodedMsg.userName == currentUserEmail ){
                                    if( ! is_doing_single_generate ){
                                        setBulkGenerateCountsForCurrentUser( messageEntry, streamSubType );
                                    } else {
                                        console.log('skipped, doing single generate');

                                        // Lets disable running ids or queued ids.
                                        var runningIds = messageEntry.encodedMsg.runningIds;
                                        var queuedIds = messageEntry.encodedMsg.queuedIds;

                                        if( runningIds.length > 0 ){
                                            $.each(runningIds, function (index, productID) {
                                                if ($('#the-list #wtai-table-list-' + productID).length) {
                                                    $('#the-list #wtai-table-list-' + productID).addClass('wtai-processing');
                                                    $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', true);
                                                    $('#the-list #wtai-table-list-' + productID).find('.transfer_feature').addClass('disabled_on_edit_button');
                                                }
                                            });
                                        }

                                        if( queuedIds.length > 0 ){
                                            $.each(queuedIds, function (index, productID) {
                                                if ($('#the-list #wtai-table-list-' + productID).length) {
                                                    $('#the-list #wtai-table-list-' + productID).addClass('wtai-processing');
                                                    $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', true);
                                                    $('#the-list #wtai-table-list-' + productID).find('.transfer_feature').addClass('disabled_on_edit_button');
                                                }
                                            });
                                        }
                                    }
                                }
                                else{
                                    if( ! is_doing_single_generate ){
                                        setBulkGenerateCountsForOtherUser( messageEntry, streamSubType );
                                    } else {
                                        console.log('skipped, doing single generate');
                                    }
                                }
                            }
                        }     
                        
                        if( requestStatus == 'Completed' || requestStatus == 'Cancelled' || requestStatus == 'Failed' ){
                            // Call reloader.
                            //$(document).trigger('wtaRefreshBulkLoader', messageEntry);

                            updateDoneProgressBar( messageEntry );
                        }

                        // Fallback for alt text.
                        if( requestStatus == 'Completed' && $('.wtai-alt-loading-metabox').length > 0 && is_doing_single_generate ){
                            var altTextMessageEntry = messageEntry;
                            altTextMessageEntry.encodedMsg.status = requestStatus;

                            var altImageIds = [];
                            $('.wtai-image-alt-metabox').each(function () {
                                var meta_object = $(this);
                                var image_id = meta_object.attr('data-id');
            
                                if (meta_object.find('.wtai-checkboxes-alt').is(':checked')) {
                                    altImageIds.push(image_id);
                                }
                            });
                            
                            if( altImageIds.length > 0 ){
                                altTextMessageEntry.encodedMsg.recordId = altImageIds.join(',');

                                $(document).trigger('wtaSingleGenerateImageAltText', altTextMessageEntry);
                            }                        
                        }
                    }                    
                }
                else if( streamType == '2' ){
                    //console.log( 'stream type 2', messageEntry );
                    if( current_record_type == streamGenerationTypeParsed ){                    
                        console.log( 'single generate result status: TYPE 2 ' + streamFieldTypeID + ' >> ' + current_record_type + ' >> ' + streamGenerationTypeParsed );
                        console.log( messageEntry );
                        if( streamFieldTypeID == 'alt_text' ){
                            //console.log('process alt text complete ', messageEntry);
                            $(document).trigger('wtaSingleGenerateImageAltText', messageEntry);
                        }
                        else{
                            var match_stream_field = false;
                            if( streamData[streamFieldTypeID] ){
                                match_stream_field = true;
                            }
                            
                            if( streamData && streamFieldTypeID && match_stream_field ){
                                var eventInfo = streamData[streamFieldTypeID];

                                eventInfo.messageEntry = messageEntry;
        
                                $(document).trigger('wtaSingleGenerateStatusUpdate', eventInfo);
                            } else {
                                // TODO: Handle refresh from rewrite KO.
                            }
                        }    
                    }   
                }
                else if( streamType == '3' ){
                    // Keyword analysis version 1. Already retired :D.
                    // Start keyword streaming.
                    //console.log( 'start keyword streaming: ' );
                    //console.log( messageEntry );
                    $(document).trigger('wtaiProcessKeywordAnalysis', messageEntry);
                } else if( streamType == '4' ){
                    if( current_record_type == streamRecordType ){
                        // Start keyword streaming version 2. The much better version!
                        console.log( 'start keyword streaming version 2: ' );
                        console.log( messageEntry );

                        $(document).trigger('wtaiProcessKeywordOptimization', messageEntry);
                    }
                } else if( streamType == '5' ){
                    if( current_record_type == streamRecordType ){
                        // Start keyword streaming version 2. The much better version!
                        console.log( 'display keyword refresh now' );
                        console.log( messageEntry );
                        $(document).trigger('wtaiProcessKeywordRefreshNow', messageEntry);
                    }
                } else if( streamType == '6' ){
                    console.log( 'display keyword drawer ? > ' + streamType + ' >> ' + current_record_type + ' >> ' + streamRecordType );
                    console.log( messageEntry );

                    if( current_record_type == streamRecordType ){
                        // Start keyword streaming version 2. The much better version!
                        console.log( 'display keyword drawer' );
                        console.log( messageEntry );
                        $(document).trigger('wtaiDisplayKeywordDrawerAfterGenerate', messageEntry);
                    }
                } else if( streamType == '8' ){
                    console.log( 'display custom notification ? > ' + streamType + ' >> ' + current_record_type + ' >> ' + streamRecordType );
                    console.log( messageEntry );

                    displayBulkTransferNotification( messageEntry );
                }
            };

            connection.on('broadcastMessage', messageCallback);
            connection.onclose(onConnectionError);
        }

        function bulkGenerateText( messageEntry ){
            console.log( 'start bulk generate text >> ' );
            console.log( messageEntry );

            $(document).trigger('wtaBulkGenerateStatusUpdate', messageEntry);
        }

        function throttleFunction(func, delay, ...args) {
            // If setTimeout is already scheduled, no need to do anything
            if (timerId) {
                return;
            }
        
            // Schedule a setTimeout after delay seconds
            timerId  =  setTimeout(function () {
                func(...args);
                
                // Once setTimeout function execution is finished, timerId = undefined so that in <br>
                // the next scroll event function execution can be scheduled by the setTimeout
                timerId  =  undefined;
            }, delay);
        }

        function initCountArray(){
            countArray['page_title'] = 0;
            countArray['page_description'] = 0;
            countArray['product_description'] = 0;
            countArray['category_description'] = 0;
            countArray['product_excerpt'] = 0;
            countArray['open_graph'] = 0;

            recordedCountArray['page_title'] = [];
            recordedCountArray['page_description'] = [];
            recordedCountArray['product_description'] = [];
            recordedCountArray['category_description'] = [];
            recordedCountArray['product_excerpt'] = [];
            recordedCountArray['open_graph'] = [];

            recordedPartialTextArray['page_title'] = [];
            recordedPartialTextArray['page_description'] = [];
            recordedPartialTextArray['product_description'] = [];
            recordedPartialTextArray['category_description'] = [];
            recordedPartialTextArray['product_excerpt'] = [];
            recordedPartialTextArray['open_graph'] = [];

            recordedDataArray['page_title'] = [];
            recordedDataArray['page_description'] = [];
            recordedDataArray['product_description'] = [];
            recordedDataArray['category_description'] = [];
            recordedDataArray['product_excerpt'] = [];
            recordedDataArray['open_graph'] = [];

            stopTagFlagArray['page_title'] = false;
            stopTagFlagArray['page_description'] = false;
            stopTagFlagArray['product_description'] = false;
            stopTagFlagArray['category_description'] = false;
            stopTagFlagArray['product_excerpt'] = false;
            stopTagFlagArray['open_graph'] = false;
        }

        function maybeEncodePartialText( text ){
            if ( ! text ){
                return '';
            }
            
            // Create a regular expression to match any of the encoded entities
            var entityRegex = new RegExp(Object.keys(entitiesEncoded).join('|'), 'g');

            // Replace the encoded entities with their corresponding characters
            var decodedString = text.replace(entityRegex, match => entitiesEncoded[match]);

            return decodedString;
        }

        function writeText( streamPartialText, elemId, streamFieldTypeID ){
            var content = tinymce.get(elemId).getContent( { format: 'raw' } );

            if( '1' === enableStreamingDebug && streamFieldTypeID === streamDebugField ){
                //console.log(streamFieldTypeID + ' >> ' + content);
            }

            if( $(content).find('.typing-cursor').length ){
                content = content.replace(/\s*<span class="typing-cursor">.*<\/span>/g, '');
                content = content.replace('<p>', '').replace('</p>', '');
            }

            content += streamPartialText + '<span class="typing-cursor">&nbsp;</span>';
            content = content.replace(/\n/g, '<br/>');
    
            var editor = tinymce.get(elemId);
            editor.setContent( content );
            editor.contentWindow.scrollTo(0, editor.contentWindow.document.body.scrollHeight);
        }

        function isReservedTag( wordToCheck ){
            // Check if the word does not match any element in the allowedElements array
            var match = reservedTags.includes(wordToCheck);

            return match;
        }

        function setBulkGenerateCountsForCurrentUser( messageEntry, streamSubType ){
            var requestID = messageEntry.encodedMsg.id;
            var requestStatus = messageEntry.encodedMsg.status;
            var bulk_completed = parseInt(messageEntry.encodedMsg.completed);
            var bulk_failed = parseInt(messageEntry.encodedMsg.failed);
            var bulk_total = parseInt(messageEntry.encodedMsg.total);
            var bulk_percentage = parseInt( bulk_completed ) / parseInt( bulk_total ) * 100;
            var bulk_success = parseInt( bulk_completed ) - parseInt( bulk_failed );
            var bulk_queued_ids = messageEntry.encodedMsg.queuedIds;
            var bulk_running_ids = messageEntry.encodedMsg.runningIds;
            var estimatedEndTime = messageEntry.encodedMsg.estimatedEndTime;
            var startTime = messageEntry.encodedMsg.startTime;
            var userName = messageEntry.encodedMsg.userName;
            var sub_type = messageEntry.encodedMsg.subType;

            // Lets check handling for 1 items. The progress bar should only appear when we are doing bulk generation.
            if( bulk_total == 1 ){
                // Disable records that are not yet done.
                if ( bulk_running_ids.length && requestStatus != 'Failed' ) {
                    $.each(bulk_running_ids, function (index, productID) {
                        if ($('#the-list #wtai-table-list-' + productID).length) {
                            $('#the-list #wtai-table-list-' + productID).addClass('wtai-processing');
                            $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', true);
                            $('#the-list #wtai-table-list-' + productID).find('.transfer_feature').addClass('disabled_on_edit_button');
                        }
                    });
                }

                if ( bulk_queued_ids.length && requestStatus != 'Failed' ) {
                    $.each(bulk_queued_ids, function (index, productID) {
                        if ($('#the-list #wtai-table-list-' + productID).length) {
                            $('#the-list #wtai-table-list-' + productID).addClass('wtai-processing');
                            $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', true);
                            $('#the-list #wtai-table-list-' + productID).find('.transfer_feature').addClass('disabled_on_edit_button');
                        }
                    });
                }

                if( $('.bulkactions .action').hasClass('disabled') == false ){
                    console.log('skipped, you are not in your current window for one item bulk generation');
                    return;
                }
            }

            var remaining_items = bulk_total - bulk_completed;

            if( requestStatus == 'Failed' ) {
                bulk_failed = bulk_failed + bulk_queued_ids.length;
                bulk_completed = bulk_completed + bulk_queued_ids.length;
            }

            var is_done = false;
            if( bulk_completed >= bulk_total ){
                bulk_percentage = 100;
                is_done = true;
            }            

            var parentContainer = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container[data-user-email="' + userName + '"]');

            if( parentContainer.length <= 0 ){
                parentContainer.remove(); // Remove the old container

                $(document).trigger('wtaiDisplayBulkGenerateTempLoader', messageEntry);

                parentContainer = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container[data-user-email="' + userName + '"]');
                
                if( parentContainer.length <= 0 ){
                    return;
                }
            }            

            if ( bulk_completed <= 0 && parentContainer.hasClass('wtai-done') ) {
                parentContainer.remove(); // Remove the old container

                // We need to reset the bulk generate count and modal.
                $(document).trigger('wtaiDisplayBulkGenerateTempLoader', messageEntry);

                parentContainer = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container[data-user-email="' + userName + '"]');
                
                if( parentContainer.length <= 0 ){
                    return;
                }
            }

            parentContainer.find('.wtai-bulk-generate-warning-text').hide(); // Hide the warning text once successfully sent to the queue.

            hideNoticesForCurrentUser();

            // Lets make sure the bulk action is disabled.
            $('#bulk-action-selector-top').prop('disabled', true);
            $('.bulkactions .action').addClass('disabled');

            if( estimatedEndTime == null ) estimatedEndTime = '';
            if( startTime == null ) startTime = '';
            
            //console.log( 'estimatedEndTime', estimatedEndTime );

            // Calculate estimated time remaining in minutes.
            if( estimatedEndTime != '' && estimatedEndTime != 'null' && startTime != '' && startTime != 'null   ' ){
                // The estimated end time looks like this: 2025-10-02T13:47:19.5836342Z
                // The start time looks like this: 2025-10-02T13:42:19.5836342Z
                // We need to convert them to a date object and then calculate the difference in minutes.
                var estimatedEndTimeDate = new Date(estimatedEndTime);
                var startTimeDate = new Date(startTime);

                // Calculate the difference in seconds.
                var estimatedTimeRemaining = (estimatedEndTimeDate - startTimeDate) / 1000;

                // Maybe from the estimated end time, get how many seconds it takes per item and then calculate the estimated time remaining.
                var secondsPerItem = estimatedTimeRemaining / bulk_total;
                var estimatedTimeRemaining = secondsPerItem * remaining_items;

                // If the seconds is more than 60, then convert it to minutes.
                var timeLabel = WTAI_STREAMING_OBJ.estimatedTextSeconds;
                if( estimatedTimeRemaining > 60 ){
                    estimatedTimeRemaining = estimatedTimeRemaining / 60;
                    timeLabel = WTAI_STREAMING_OBJ.estimatedTextMinutes;
                }

                // Make the estimated time remaining rounded to the nearest minute.
                estimatedTimeRemaining = Math.round(estimatedTimeRemaining);

                var estimatedTimeFullLabel = WTAI_STREAMING_OBJ.estimatedText + ' ' + estimatedTimeRemaining + ' ' + timeLabel;

                //console.log( 'estimatedTimeRemaining my own', estimatedTimeRemaining );
                if( parentContainer.find('.wtai-estimated-time').length > 0 ){
                    parentContainer.find('.wtai-estimated-time').text('(' + estimatedTimeFullLabel + ')');
                } else {
                    parentContainer.find('.wtai-bulk-generate-headline-txt').append('<span class="wtai-estimated-time">(' + estimatedTimeFullLabel + ')</span>');
                }
            }                

            parentContainer.attr('data-user-email', messageEntry.encodedMsg.userName);
            
            parentContainer.find('.wtai-main-loading').css('width', bulk_percentage + '%');

            if( bulk_failed > 0 ){
                var processed_label = WTAI_STREAMING_OBJ.processedText.replace('%1$d', bulk_completed);
                processed_label = processed_label.replace('%2$d', bulk_total);

                parentContainer.find('.wtai-loading-header-number-start').html(processed_label);

                var completed_label = WTAI_STREAMING_OBJ.completedText.replace('%s', bulk_success);

                parentContainer.find('.wtai-loading-header-number-end').html(completed_label);

                var failed_label = WTAI_STREAMING_OBJ.failedText.replace('%s', bulk_failed);
                parentContainer.find('.wtai-loading-header-number-failed').html(failed_label);
            } else {
                parentContainer.find('.wtai-loading-header-number-start .wtai-bulk-ko-processed-count').text(bulk_completed);
                parentContainer.find('.wtai-loading-header-number-start .wtai-bulk-ko-total-count').text(bulk_total);
                parentContainer.find('.wtai-loading-header-number-end .wtai-bulk-ko-completed-count').text(bulk_success);
            }
            
            if( remaining_items <= 2 ){
                parentContainer.find('.bulk-generate-cancel').addClass('disabled');
            } else {
                parentContainer.find('.bulk-generate-cancel').removeClass('disabled');
            }

            var type = 'generate';
            if( sub_type == '2' ){
                type = 'ko';
            }

            //console.log( 'current user sub_type' + sub_type + ' >> type' + type );

            // Set generating or KO label.
            setBulkGenerateLabel( parentContainer, type, requestStatus, sub_type );

            // Update the minimized progressbar status.
            updateMinimizedProgressBar();

            $(document).trigger('wtaEnableWTAUserList', messageEntry);          
        }

        function setBulkGenerateCountsForOtherUser( messageEntry, streamSubType ){
            var requestStatus = messageEntry.encodedMsg.status;
            var bulk_completed = parseInt( messageEntry.encodedMsg.completed );
            var bulk_failed = parseInt( messageEntry.encodedMsg.failed );
            var bulk_total = parseInt( messageEntry.encodedMsg.total );
            var bulk_percentage = parseInt( bulk_completed ) / parseInt( bulk_total ) * 100;
            var remaining_items = parseInt( bulk_total ) - parseInt( bulk_completed );
            var bulk_success = parseInt( bulk_completed ) - parseInt( bulk_failed );
            var bulk_queued_ids = messageEntry.encodedMsg.queuedIds;
            var requestID = messageEntry.encodedMsg.id;
            var estimatedEndTime = messageEntry.encodedMsg.estimatedEndTime;
            var startTime = messageEntry.encodedMsg.startTime;
            var sub_type = messageEntry.encodedMsg.subType;

            // Skip for single item for other users.
            if( bulk_total <= 1 ){
                $(document).trigger('wtaEnableWTAList', messageEntry);
                return;
            }

            var userName = messageEntry.encodedMsg.userName;
            var parentContainer = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container[data-user-email="' + userName + '"]');

            if( parentContainer.length <= 0 ){
                // Enable the loader once.
                $(document).trigger('wtaEnableBulkLoaderOthers', messageEntry);
            }        

            parentContainer = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container[data-user-email="' + userName + '"]');
            
            if( requestStatus == 'Failed' ) {
                bulk_failed = bulk_failed + bulk_queued_ids.length;
                bulk_completed = bulk_completed + bulk_queued_ids.length;
            }

            var is_done = false;
            if( bulk_completed >= bulk_total ){
                bulk_percentage = 100;
                is_done = true;
            }            

            if( parentContainer != null && parentContainer.length > 0 ){      
                parentContainer.find('.wtai-bulk-generate-warning-text').hide(); //Always hide the warning text for other users.
                
                if( remaining_items <= 2 ){
                    parentContainer.find('.bulk-generate-cancel').addClass('disabled');
                }
                
                parentContainer.find('.wtai-main-loading').css('width', bulk_percentage + '%');

                if( bulk_failed > 0 ){
                    var processed_label = WTAI_STREAMING_OBJ.processedText.replace('%1$d', bulk_completed);
                    processed_label = processed_label.replace('%2$d', bulk_total);

                    parentContainer.find('.wtai-loading-header-number-start').html(processed_label);

                    var completed_label = WTAI_STREAMING_OBJ.completedText.replace('%s', bulk_success);

                    parentContainer.find('.wtai-loading-header-number-end').html(completed_label);

                    var failed_label = WTAI_STREAMING_OBJ.failedText.replace('%s', bulk_failed);
                    parentContainer.find('.wtai-loading-header-number-failed').html(failed_label);
                } else {
                    parentContainer.find('.wtai-loading-header-number-start .wtai-bulk-ko-processed-count').text(bulk_completed);
                    parentContainer.find('.wtai-loading-header-number-start .wtai-bulk-ko-total-count').text(bulk_total);
                    parentContainer.find('.wtai-loading-header-number-end .wtai-bulk-ko-completed-count').text(bulk_success);
                }

                var type = 'generate';
                if( sub_type == '2' ){
                    type = 'ko';
                }

                //console.log( 'other user sub_type' + sub_type + ' >> type' + type );

                // Set generating or KO label.
                setBulkGenerateLabel( parentContainer, type, requestStatus, sub_type );

                if( estimatedEndTime == null ) estimatedEndTime = '';
                if( startTime == null ) startTime = '';

                if( estimatedEndTime != '' && estimatedEndTime != 'null' && startTime != '' && startTime != 'null' ){
                    // The estimated end time looks like this: 2025-10-02T13:47:19.5836342Z
                    // The start time looks like this: 2025-10-02T13:42:19.5836342Z
                    // We need to convert them to a date object and then calculate the difference in minutes.
                    var estimatedEndTimeDate = new Date(estimatedEndTime);
                    var startTimeDate = new Date(startTime);

                    // Calculate the difference in seconds.
                    var estimatedTimeRemaining = (estimatedEndTimeDate - startTimeDate) / 1000;

                    // Maybe from the estimated end time, get how many seconds it takes per item and then calculate the estimated time remaining.
                    var secondsPerItem = estimatedTimeRemaining / bulk_total;
                    var estimatedTimeRemaining = secondsPerItem * remaining_items;

                    // If the seconds is more than 60, then convert it to minutes.
                    var timeLabel = WTAI_STREAMING_OBJ.estimatedTextSeconds;
                    if( estimatedTimeRemaining > 60 ){
                        estimatedTimeRemaining = estimatedTimeRemaining / 60;
                        timeLabel = WTAI_STREAMING_OBJ.estimatedTextMinutes;
                    }

                    // Make the estimated time remaining rounded to the nearest minute.
                    estimatedTimeRemaining = Math.round(estimatedTimeRemaining);

                    var estimatedTimeFullLabel = WTAI_STREAMING_OBJ.estimatedText + ' ' + estimatedTimeRemaining + ' ' + timeLabel;

                    //console.log( 'estimatedTimeRemaining others', estimatedTimeRemaining );
                    if( parentContainer.find('.wtai-estimated-time').length > 0 ){
                        parentContainer.find('.wtai-estimated-time').text('(' + estimatedTimeFullLabel + ')');
                    } else {
                        parentContainer.find('.wtai-bulk-generate-headline-txt').append('<span class="wtai-estimated-time">(' + estimatedTimeFullLabel + ')</span>');
                    }
                }
            }         
            
            // Update the minimized progressbar status.
            updateMinimizedProgressBar();

            $(document).trigger('wtaEnableWTAList', messageEntry);     
        }

        function setBulkGenerateLabel( parentContainer, type = 'generate', requestStatus, sub_type ){
            if( parentContainer.length <= 0 ){
                return;
            }

            if( type == 'generate' ){
                if( sub_type == '1' ){
                    parentContainer.find('.wtai-generate-headline-progress-txt').html( WTAI_STREAMING_OBJ.generatingFullAutoTextLabel );
                } else {
                    parentContainer.find('.wtai-generate-headline-progress-txt').html( WTAI_STREAMING_OBJ.generatingTextLabel );
                }
                parentContainer.addClass('wtai-bulk-has-generate');
            } else if( type == 'ko' ){
                parentContainer.find('.wtai-generate-headline-progress-txt').html( WTAI_STREAMING_OBJ.keywordAnalysisInProgressLabel );
                parentContainer.addClass('wtai-bulk-has-ko');
            }

            if( requestStatus == 'Cancelling' ){
                parentContainer.find('.wtai-loading-details-container').addClass('wtai-bulk-cancelling');
                parentContainer.find('.wtai-generate-headline-progress-txt').html( WTAI_STREAMING_OBJ.bulkCancellingText );
                parentContainer.find('.wtai-estimated-time').remove();
            }

            // Update the bulk progress bar notice label.
            updateBulkProgressBarNoticeLabel();
        }

        function updateDoneProgressBar( messageEntry ){
            console.log( 'updateDoneProgressBar', messageEntry );

            var requestID = messageEntry.encodedMsg.id;
            var requestStatus = messageEntry.encodedMsg.status;
            var subType = messageEntry.encodedMsg.subType;
            var completedIds = messageEntry.encodedMsg.completedIds;
            var failedIds = messageEntry.encodedMsg.failedIds;
            var queuedIds = messageEntry.encodedMsg.queuedIds;
            var total = parseInt( messageEntry.encodedMsg.total );
            var userName = messageEntry.encodedMsg.userName;

            var totalCompleted = completedIds.length;
            var totalFailed = failedIds.length;

            if( requestStatus == 'Failed' ) {
                totalFailed = totalFailed + queuedIds.length;
            }

            var doneMessage = '';
            if( requestStatus == 'Completed' ){
                if( subType == '0' ){
                    doneMessage = WTAI_STREAMING_OBJ.completedGenerateText;
                } else if( subType == '1' ){
                    doneMessage = WTAI_STREAMING_OBJ.completedFullAutomationText;
                }
                else if( subType == '2' ){
                    doneMessage = WTAI_STREAMING_OBJ.completedKeywordAnalysisText;
                }
            }
            if( requestStatus == 'Cancelled' ){
                doneMessage = WTAI_STREAMING_OBJ.cancelledTextLabel;
            }

            if( totalFailed > 0 || requestStatus == 'Failed' ){
                doneMessage = WTAI_STREAMING_OBJ.failedTextLabel;
            }

            var wrapper = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container[data-request-id="' + requestID + '"]');

            // Remove ongoing class and add done class.
            wrapper.find('.wtai-loading-details-container').removeClass('wtai-ongoing').addClass('wtai-done');

            if( totalFailed > 0 || requestStatus == 'Failed' ){
                wrapper.find('.wtai-loading-details-container').addClass('wtai-bulk-error');
            }

            // Enable the button of the requestID and then change its label to OK.
            wrapper.find('.action-bulk-generate').removeClass('disabled').removeClass('bulk-generate-cancel');
            wrapper.find('.action-bulk-generate').addClass('wtai-bulk-generate-submit');
            wrapper.find('.action-bulk-generate').addClass('button-primary');
            wrapper.find('.action-bulk-generate').removeClass('disabled').html(WTAI_STREAMING_OBJ.okText);
            
            // Done message update.
            wrapper.find('.wtai-bulk-generate-headline-txt-wrapper .wtai-bulk-generate-headline-txt').text(doneMessage);

            var currentUserEmail = WTAI_STREAMING_OBJ.userEmail;
            var isOwnJob = false;
            if( userName == currentUserEmail ){
                isOwnJob = true;
            }
                        
            if( isOwnJob ){
                $('#bulk-action-selector-top').prop('disabled', false);
                $('.bulkactions .action').removeClass('disabled');
            }
            
            if( requestStatus == 'Cancelled' ){
                wrapper.find('.wtai-loading-header-number').remove();
                wrapper.remove();
            }

            //console.log( 'currentUserEmail ' + currentUserEmail + ' >> userName ' + userName );

            // Remove completed job that is not created by our user.
            if( currentUserEmail != userName ){
                wrapper.remove();
            }

            // Get total number of jobs.
            var totalJobs = $('.wtai-loading-estimate-time-container').length;
            
            //console.log( 'totalJobs', totalJobs );
            if( totalJobs <= 0 ){
                $('#wtai-loader-estimated-time').hide();
            }

            if( total <= 1 ){
                //console.log('reneable for 1 user > completedIds', completedIds);
                if ( completedIds.length ) {
                    $.each(completedIds, function (index, productID) {
                        if ($('#the-list #wtai-table-list-' + productID).length) {
                            $('#the-list #wtai-table-list-' + productID).removeClass('wtai-processing');
                            $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', false);
                        }
                    });
                }
            }
            
            /*console.log( 'requestStatus', requestStatus );
            console.log( 'totalFailed', totalFailed );
            console.log( 'total', total );
            console.log( 'totalCompleted', totalCompleted );
            console.log( 'doneMessage', doneMessage );*/

            if( wrapper.length > 0 ){
                if( totalFailed == total ){
                    wrapper.find('.wtai-loading-header-number').html(WTAI_STREAMING_OBJ.allErrorLabel.replace('%s', totalFailed));
    
                    if( totalJobs == 1){
                        $('#wtai-loader-estimated-time').find('.wtai-bulk-bottom-info-wrap').hide();
                    } else {
                        $('#wtai-loader-estimated-time').find('.wtai-bulk-bottom-info-wrap').show();
                    }
                } 
                else if( totalCompleted == total && totalFailed <= 0 ){
                    wrapper.find('.wtai-loading-header-number').html(WTAI_STREAMING_OBJ.allCompletedLabel.replace('%s', totalCompleted));
                } else {
                    wrapper.find('.wtai-loading-header-number-start').remove();
                }
    
                // Remove the estimated time.
                wrapper.find('.wtai-estimated-time').remove();   
    
                wrapper.removeClass('wtai-ongoing').addClass('wtai-done');
            }         

            // Update the minimized progressbar status.
            updateMinimizedProgressBar();

            //console.log('messageEntry', messageEntry);

            $(document).trigger('wtaEnableWTACompletedList', messageEntry);

            // Lets check if no progressbar is showing.
            // Reenable the disabled grid list.
            if( totalJobs <= 0 ){
                $('.wtai-list-table tbody tr').removeClass('wtai-processing');
                $('.wtai-list-table tbody tr').removeClass('wtai-processing-transfer');
                $('.wtai-list-table tbody tr').removeClass('wtai-ko-processing');
                $('.wtai-list-table tbody tr').find('.wtai-cwe-selected').prop('disabled', false);
                $('.wtai-list-table tbody tr').find('.wtai-cwe-action-button.generate').addClass('wtai-disabled-button');
                $('.wtai-list-table tbody tr').find('.transfer_feature').removeClass('wtai-disabled-button');
            }

            if( total > 1 ){
                // Handling if edit page is opened.
                $(document).trigger('wtaiKODoneSingleGeneration.wtai', messageEntry);
            }

            // Update the bulk progress bar notice label.
            updateBulkProgressBarNoticeLabel();
        }

        function displayBulkTransferNotification( messageEntry ){
            var currentUserEmail = WTAI_STREAMING_OBJ.userEmail;
            var statusDisplay = '';
            var statusDisplaySub = '';
            var completedCounterDisplay = '';
            var broadcastUserEmail = messageEntry.encodedMsg.userName;
            var metaData = null;
            var batchNo = parseInt( messageEntry.encodedMsg.batch_no );
            var totalToTransfer = parseInt( messageEntry.encodedMsg.total );

            var runningIds = messageEntry.encodedMsg.runningIds;
            var queuedIds = messageEntry.encodedMsg.queuedIds;
            var completedIds = messageEntry.encodedMsg.completedIds;
            var requestStatus = messageEntry.encodedMsg.status;
            var recordIds = [];
            var failedIds = messageEntry.encodedMsg.failedIds;

            //console.log( 'failedIds.length', failedIds.length );
            //console.log( 'completedIds.length', completedIds.length );

            if( failedIds.length == totalToTransfer){
                requestStatus = 'Failed';
            }

            var totalCompleted = completedIds.length;
            var totalFailed = failedIds.length;

            var successIds = [];
            // Remove the failed ids from the completed ids.
            $.each(completedIds, function (index, productID) {
                if( failedIds.indexOf(productID) == -1 ){
                    successIds.push(productID);
                }
            });

            var totalSuccess = successIds.length;

            if( requestStatus == 'Failed' ) {
                totalFailed = totalFailed + queuedIds.length;
            }

            if( requestStatus == 'Running' || requestStatus == 'Pending' ){
                statusDisplay = WTAI_STREAMING_OBJ.bulktransferOngoingText;
            } else if( requestStatus == 'Completed' ){
                statusDisplay = WTAI_STREAMING_OBJ.bulktransferDoneText;
            } else if( requestStatus == 'Failed' ){
                statusDisplay = WTAI_STREAMING_OBJ.failedTextLabel;                              
            }

            if( totalFailed == totalToTransfer ){
                completedCounterDisplay = '<span class="wtai-bulk-ko-failed-count">' + totalFailed + ' ' + WTAI_STREAMING_OBJ.failedText1 + '</span>';
            } else  if( totalFailed > 0 && totalSuccess > 0 && totalCompleted == totalToTransfer ){
                completedCounterDisplay = '<span class="wtai-bulk-ko-completed-count">' + totalSuccess + ' ' + WTAI_STREAMING_OBJ.successfulText1 + ' ' + WTAI_STREAMING_OBJ.andText1 + ' </span><span class="wtai-bulk-ko-failed-count">' + totalFailed + ' ' + WTAI_STREAMING_OBJ.failedText1 + '</span>';
            } else if( totalSuccess == totalToTransfer && totalCompleted == totalToTransfer ){
                completedCounterDisplay = '<span class="wtai-bulk-ko-completed-count">' + totalSuccess + ' ' + WTAI_STREAMING_OBJ.successfulText1 + '</span>';
            } else if( totalCompleted < totalToTransfer && totalFailed > 0 ) {
                completedCounterDisplay = '<span>';
                completedCounterDisplay += '<span class="wtai-loading-header-number-start">';
				completedCounterDisplay += '<span class="wtai-bulk-ko-processed-count">' + totalCompleted + '</span> / <span class="wtai-bulk-ko-total-count">'+ totalToTransfer +'</span> ' + WTAI_STREAMING_OBJ.processedText1 + ', </span>';
                completedCounterDisplay += '<span class="wtai-loading-header-number-end">';
                completedCounterDisplay += ' <span class="wtai-bulk-ko-completed-count">'+ totalSuccess +'</span> ' + WTAI_STREAMING_OBJ.successfulText1 + '</span>  ' + WTAI_STREAMING_OBJ.andText1 + ' ';
                completedCounterDisplay += '<span class="wtai-bulk-ko-failed-count">' + totalFailed + ' ' + WTAI_STREAMING_OBJ.failedText1 + '</span>';
                completedCounterDisplay += '</span>';
            } else if( totalCompleted < totalToTransfer && totalFailed <= 0 ) {
                completedCounterDisplay = '<span>';
                completedCounterDisplay += '<span class="wtai-loading-header-number-start">';
				completedCounterDisplay += '<span class="wtai-bulk-ko-processed-count">' + totalCompleted + '</span> / <span class="wtai-bulk-ko-total-count">'+ totalToTransfer +'</span> ' + WTAI_STREAMING_OBJ.processedText1 + '</span>';
                completedCounterDisplay += '<span class="wtai-loading-header-number-end">';
                completedCounterDisplay +=   ' ' + WTAI_STREAMING_OBJ.andText1 + '  <span class="wtai-bulk-ko-completed-count">'+ totalSuccess +'</span> ' + WTAI_STREAMING_OBJ.successfulText1 + '</span>';
                completedCounterDisplay += '</span>';
            }

            var isOwnJob = false;
            if( broadcastUserEmail == WTAI_STREAMING_OBJ.userEmail ){
                isOwnJob = true;

                hideNoticesForCurrentUser();
            }            

            if( isOwnJob ){
                // Lets check handling for 1 items. The progress bar should only appear when we are doing bulk generation.
                if( totalToTransfer == 1 ){
                    if( $('.bulkactions .action').hasClass('disabled') == false ){
                        console.log('skipped, you are not in your current window for one item bulk transfer');

                        // Disable records that are not yet done.
                        if ( queuedIds.length && requestStatus != 'Failed' ) {
                            $.each(queuedIds, function (index, productID) {
                                if ($('#the-list #wtai-table-list-' + productID).length) {
                                    $('#the-list #wtai-table-list-' + productID).addClass('wtai-processing');
                                    $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', true);
                                    $('#the-list #wtai-table-list-' + productID).find('.transfer_feature').addClass('disabled_on_edit_button');
                                }
                            });
                        }
                        return;
                    }
                }
            }

            // Lets remove current user generate action if there is one for the current user.
            if( isOwnJob && $('.wtai-loading-estimate-time-container-generate[data-user-email="' + currentUserEmail + '"]').length > 0 ){
                $('.wtai-loading-estimate-time-container-generate[data-user-email="' + currentUserEmail + '"]').remove();
            }       

            if( isOwnJob ){
                $('#bulk-action-selector-top').prop('disabled', true);
                $('.bulkactions .action').addClass('disabled');

                $('.wtai-cwe-action-button-transfer').addClass('disabled_on_edit_button');                
            }  

            // Disable records that are not yet done.
            if ( runningIds.length && requestStatus != 'Failed' ) {
                $.each(runningIds, function (index, productID) {
                    if ($('#the-list #wtai-table-list-' + productID).length) {
                        $('#the-list #wtai-table-list-' + productID).addClass('wtai-processing');
                        $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', true);
                        $('#the-list #wtai-table-list-' + productID).find('.transfer_feature').addClass('disabled_on_edit_button');
                    }
                });
            }

            if ( queuedIds.length && requestStatus != 'Failed' ) {
                $.each(queuedIds, function (index, productID) {
                    if ($('#the-list #wtai-table-list-' + productID).length) {
                        $('#the-list #wtai-table-list-' + productID).addClass('wtai-processing');
                        $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', true);
                        $('#the-list #wtai-table-list-' + productID).find('.transfer_feature').addClass('disabled_on_edit_button');
                    }
                });
            }

            if ( completedIds.length ) {
                $.each(completedIds, function (index, productID) {
                    if ($('#the-list #wtai-table-list-' + productID).length) {
                        $('#the-list #wtai-table-list-' + productID).removeClass('wtai-processing');
                        $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', false);
                    }
                });
            }

            if ( failedIds.length ) {
                $.each(failedIds, function (index, productID) {
                    if ($('#the-list #wtai-table-list-' + productID).length) {
                        $('#the-list #wtai-table-list-' + productID).removeClass('wtai-processing');
                        $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', false);
                    }
                });
            }

            // Reenable all products since it is Cancelled.
            if( requestStatus == 'Cancelled' ){
                $.each(recordIds, function (index, productID) {
                    if ($('#the-list #wtai-table-list-' + productID).length) {
                        $('#the-list #wtai-table-list-' + productID).removeClass('wtai-processing');
                        $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', false);
                    }
                });
            }

            if( totalToTransfer <= 1 && requestStatus != 'Failed' ){
                /*console.log( 'totalToTransfer <= 1', totalToTransfer );
                console.log( 'broadcastUserEmail', broadcastUserEmail );
                console.log( 'WTAI_STREAMING_OBJ.userEmail', WTAI_STREAMING_OBJ.userEmail );*/
                
                // Check if the current logged in user is not the one who initiated the transfer, then we will skip displaying the transfer.
                if( broadcastUserEmail != WTAI_STREAMING_OBJ.userEmail ){
                    return;
                }
            }

            var parentContainer = $('.wtai-loading-estimate-time-container-transfer[data-user-email="' + broadcastUserEmail + '"]');

            if( parentContainer.length <= 0 ){
                // Enable the loader once.
                $(document).trigger('wtaLoadBulktransferTempLoader', messageEntry);
            }           

            //console.log('broadcastUserEmail', broadcastUserEmail);

            var wrapper = $('.wtai-loading-estimate-time-container-transfer[data-user-email="' + broadcastUserEmail + '"]');

            //console.log( 'wrapper', wrapper.length );
            //console.log( 'isOwnJob', isOwnJob );

            if( wrapper.length == 0 ){
                return;
            }

            wrapper.find('.wtai-bulk-generate-headline-txt .wtai-generate-headline-progress-txt').html(statusDisplay);
            wrapper.find('.wtai-bulk-transfer-warning-text').html(statusDisplaySub);

            if( isOwnJob ){
                // Disable the Cancel button for other users.
                if( requestStatus == 'Pending' ){
                    wrapper.find('.wtai-action-bulk-transfer-cancel').addClass('disabled');
                }
                else{
                    wrapper.find('.wtai-action-bulk-transfer-cancel').removeClass('disabled');
                }
                wrapper.find('.wtai-preparing-process-warning-text').show();
                wrapper.find('.wtai-transfer-manual-process-warning-text').show();
            } else {
                // Disable the Cancel button for other users.
                wrapper.find('.wtai-action-bulk-transfer-cancel').addClass('disabled');
                wrapper.find('.wtai-preparing-process-warning-text').hide();
                wrapper.find('.wtai-transfer-manual-process-warning-text').hide();
            }         

            // Populate the column with the updated transferred text.
            if( metaData ){
                $.each(metaData, function (metaRecordID, metaDataValues) {
                    // Loop through the metaData and update the fields.
                    $.each(metaDataValues, function (metaFieldID, metaFieldValue) {
                        if ($('#the-list #wtai-table-list-' + metaRecordID).length) {
                            if( metaFieldID == 'wtai_transfer_date' ){
                                //console.log( 'metaFieldID > ' + metaFieldID + ' > metaFieldValue > ' + metaFieldValue );
                                $('#the-list #wtai-table-list-' + metaRecordID).find('.column-wtai_transfer_date').html(metaFieldValue);
                            } else {
                                if( $('#the-list #wtai-table-list-' + metaRecordID).find('.column-' + metaFieldID + ' .wtai-text-description').length > 0 ){
                                    $('#the-list #wtai-table-list-' + metaRecordID).find('.column-' + metaFieldID + ' .wtai-text-description').html(metaFieldValue.trimmedText);
                                } else {
                                    $('#the-list #wtai-table-list-' + metaRecordID).find('.column-' + metaFieldID).html(metaFieldValue.trimmedText);
                                }
                            }
                        }
                    });
                });
            }

            // Lets update the progress bar.
            var bulk_completed = messageEntry.encodedMsg.completed;
            var bulk_failed = messageEntry.encodedMsg.failed;
            var bulk_total = messageEntry.encodedMsg.total;
            var bulk_percentage = parseInt( bulk_completed ) / parseInt( bulk_total ) * 100;
            var bulk_success = parseInt( bulk_completed ) - parseInt( bulk_failed );

            var is_done = false;
            if( bulk_completed >= bulk_total ){
                bulk_percentage = 100;
                is_done = true;
            }

            var remaining_items = bulk_total - bulk_completed;

            if( remaining_items <= 2 && requestStatus != 'Pending' ){
                // Disable the Cancel button.
                wrapper.find('.wtai-action-bulk-transfer-cancel').addClass('disabled');
            }

            /*console.log( 'bulk_percentage', bulk_percentage );
            console.log( 'bulk_completed', bulk_completed );
            console.log( 'bulk_total', bulk_total );
            console.log( 'bulk_success', bulk_success );
            console.log( 'bulk_failed', bulk_failed );
            console.log( 'remaining_items', remaining_items );
            console.log( 'is_done', is_done );
            console.log( 'requestStatus', requestStatus );*/

            wrapper.find('.wtai-main-loading').css('width', bulk_percentage + '%');
            wrapper.find('.wtai-generate-username').text(broadcastUserEmail);

            if( bulk_failed > 0 ){
                var processed_label = WTAI_STREAMING_OBJ.processedText.replace('%1$d', bulk_completed);
                processed_label = processed_label.replace('%2$d', bulk_total);

                wrapper.find('.wtai-loading-header-number-start').html(processed_label);

                var completed_label = WTAI_STREAMING_OBJ.completedText.replace('%s', bulk_success);

                wrapper.find('.wtai-loading-header-number-end').html(completed_label);

                var failed_label = WTAI_STREAMING_OBJ.failedText.replace('%s', bulk_failed);
                wrapper.find('.wtai-loading-header-number-failed').html(failed_label);
            } else {
                wrapper.find('.wtai-loading-header-number-start .wtai-bulk-ko-processed-count').text(bulk_completed);
                wrapper.find('.wtai-loading-header-number-start .wtai-bulk-ko-total-count').text(bulk_total);
                wrapper.find('.wtai-loading-header-number-end .wtai-bulk-ko-completed-count').text(bulk_success);
            }

            if( completedCounterDisplay != '' ){
                wrapper.find('.wtai-loading-header-number').html(completedCounterDisplay);
            }

            // Handling for Done jobs.
            if( requestStatus == 'Completed' || requestStatus == 'Cancelled' || requestStatus == 'Failed' ){
                if( requestStatus == 'Failed' ){
                    wrapper.find('.wtai-loading-details-container').addClass('wtai-bulk-error');
                    wrapper.find('.wtai-loading-details-container').addClass('wtai-failed');
                }

                $('.wtai-global-loader').removeClass('wtai-is-active');
                $('.wtai-ai-logo').removeClass('wtai-hide');

                if( isOwnJob ){
                    $('#bulk-action-selector-top').prop('disabled', false);
                    $('.bulkactions .action').removeClass('disabled');

                    $('.wtai-cwe-action-button-transfer').removeClass('disabled_on_edit_button');
                }

                // Enable the button of the requestID and then change its label to OK.
                // Remove ongoing class and add done class.
                wrapper.find('.wtai-loading-details-container').removeClass('wtai-ongoing').addClass('wtai-done');
                wrapper.find('.wtai-loading-header-number').html(completedCounterDisplay);

                wrapper.removeClass('wtai-ongoing').addClass('wtai-done');

                // Enable the button of the requestID and then change its label to OK.
                wrapper.find('.wtai-action-bulk-transfer-cancel').hide();
                wrapper.find('.wtai-action-bulk-transfer').removeClass('disabled');
                wrapper.find('.wtai-action-bulk-transfer').removeClass('bulk-transfer-ok-btn-hidden').show();

                // Do done processing here.
                if( ! isOwnJob || requestStatus == 'Cancelled' ){
                    //console.log( 'Removing wrapper >>>' + requestStatus, wrapper.length );
                    wrapper.remove();
                }

                // Get total number of jobs.
                var totalJobs = $('.wtai-loading-estimate-time-container').length;
                
                if( totalJobs <= 0 ){
                    $('#wtai-loader-estimated-time').hide();
                }

                // Get updated transferred data.
                $(document).trigger('wtaiGetCompletedTransferredData', messageEntry);
            }

            // Update the minimized progressbar status.
            updateMinimizedProgressBar();

            // Update the bulk progress bar notice label.
            updateBulkProgressBarNoticeLabel();
        }

        function updateMinimizedProgressBar(){
            var jobsCount = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container').length;
            var completedJobCount = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container.wtai-done').length;
            var errorJobCount = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container .wtai-loading-details-container.wtai-bulk-error').length;

            if( jobsCount == completedJobCount ){
                $('.wtai-bulk-minimized-label .wtai-bulk-generate-check-label-wrap').html(WTAI_STREAMING_OBJ.bulkGeneratempDoneText);
                $('.wtai-bulk-minimized-label').removeClass('wtai-ongoing').addClass('wtai-done');
            } else {
                $('.wtai-bulk-minimized-label .wtai-bulk-generate-check-label-wrap').html(WTAI_STREAMING_OBJ.bulkGeneratempOngoingText);
                $('.wtai-bulk-minimized-label').removeClass('wtai-done').addClass('wtai-ongoing');
            }

            if( errorJobCount > 0 ){
                $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').addClass('wtai-bulk-error');
            } else {
                $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').removeClass('wtai-bulk-error');
            }
        }

        function updateBulkProgressBarNoticeLabel(){
            $(document).trigger('wtaiBulkProgressBarNoticeLabelUpdate');
        }

        function hideNoticesForCurrentUser(){
            if ($('.wtai-bulk-generate-error').length) {
                $('.wtai-bulk-generate-error').remove();
    
                // resize window.
                $(window).trigger('resize');
            }
    
            if ($('.wtai-rest-ping-error-notice-wrapper').length) {
                $('.wtai-rest-ping-error-notice-wrapper').remove();
    
                // resize window.
                $(window).trigger('resize');
            }

            if ($('.wtai-bulk-transfer-error-notice').length) {
                $('.wtai-bulk-transfer-error-notice').remove();
    
                $(window).trigger('resize');
            }
        }

        return {
            'init' : init,
            'maybeReconnect' : maybeReconnect,
            'disconnect' : function() {
                console.log('disconnecting SignalR');

                if (connection) {
                    connection.stop();
                    disconnected = true;
                    window.WTAStreamConnected = false;
                    console.log('SignalR connection disconnected');
                }
            }
        };
    }();

    wtaStream.init();

    window.onfocus=function() {
        wtaStream.maybeReconnect();
    };

    window.onmousemove=function() {
        wtaStream.maybeReconnect();
    };

    function cleanupWindowObjects() {
        const windowObjects = [
            'WTAStreamConnected',
            'wtaStreamData',
            'wtaStreamQueueData',
        ];

        windowObjects.forEach(object => {
            if (typeof window[object] !== 'undefined') {
                window[object] = null;
                delete window[object];
            }
        });
    }

    function destroyWTAI() {
        cleanupWindowObjects();
    }

    $(document).on('click', '.wtai-btn-test-disconnect-signalr', function() {
        wtaStream.disconnect();
    });

    $(document).on('click', '.wtai-btn-test-reconnect-signalr', function() {
        wtaStream.maybeReconnect();

        $(document).trigger('wtaStreamingConnected');
    });

    $(window).on('beforeunload', destroyWTAI);
});
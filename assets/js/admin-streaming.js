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
        var autoReconnect = true; // Enable auto reconnect !!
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

        function syncGridTitleDisabledState( rowScope ) {
            var rows = rowScope && rowScope.length ? rowScope : $('.wtai-list-table tbody tr');

            rows.each(function() {
                var row = $(this);
                var shouldDisableTitle =
                    row.hasClass('wtai-processing') ||
                    row.hasClass('wtai-ko-processing') ||
                    row.hasClass('wtai-processing-transfer') ||
                    row.find('.wtai-cwe-action-button.wtai-cwe-action-button-edit').hasClass('disabled_on_edit_button');

                row.find('.wtai_title > a.wtai-cwe-action-title').toggleClass('disabled_on_edit_button', shouldDisableTitle);
            });
        }
        
        var init = function(){
            connectTostream();
            initCountArray();
            syncGridTitleDisabledState();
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

        function maybeHandleSingleTransferConnectionError() {
            if (
                typeof window.WTAISingleTransferInProgress !== 'undefined' &&
                window.WTAISingleTransferInProgress &&
                $('#wtai-edit-post-id').length > 0
            ) {
                $(document).trigger('wtaiSingleTransferConnectionError');
            }
        }

        function syncSingleTransferProgressState( totalToTransfer, requestStatus, isOwnJob ) {
            if (
                typeof window.WTAISingleTransferInProgress === 'undefined' ||
                ! isOwnJob ||
                totalToTransfer > 1
            ) {
                return;
            }

            if( requestStatus == 'Completed' || requestStatus == 'Cancelled' || requestStatus == 'Failed' ){
                window.WTAISingleTransferInProgress = false;
            } else if( requestStatus == 'Pending' || requestStatus == 'Running' || requestStatus == 'Cancelling' ) {
                window.WTAISingleTransferInProgress = true;
            }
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

            maybeHandleSingleTransferConnectionError();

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
            encodedMsg = JSON.parse(encodedMsg);
    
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

            function handleOutageNoticeSignalR(messageEntry){
                var outageNoticePayload = {};
                var outageNoticeMessage = '';
                var outageNoticeDateEnd = '';
                var outageNoticeProvider = '';

                if( typeof window.WTAI_OUTAGE_NOTICE === 'undefined' || typeof window.WTAI_OUTAGE_NOTICE.update !== 'function' ){
                    return;
                }

                if( messageEntry && messageEntry.encodedMsg ){
                    outageNoticeMessage = messageEntry.encodedMsg.text || '';
                    outageNoticeDateEnd = messageEntry.encodedMsg.dateEnd || '';
                    outageNoticeProvider = messageEntry.encodedMsg.provider || '';
                }

                if( typeof window.WTAI_OUTAGE_NOTICE.buildFromMessage === 'function' ){
                    outageNoticePayload = window.WTAI_OUTAGE_NOTICE.buildFromMessage( outageNoticeMessage, outageNoticeDateEnd, outageNoticeProvider );
                } else {
                    outageNoticePayload = {
                        active: false,
                        text: outageNoticeMessage,
                        dateEnd: outageNoticeDateEnd,
                        provider: outageNoticeProvider
                    };
                }

                if( outageNoticePayload.active ){
                    if( typeof window.WTAI_OUTAGE_NOTICE.showExpanded === 'function' ){
                        window.WTAI_OUTAGE_NOTICE.showExpanded(outageNoticePayload);
                    } else {
                        window.WTAI_OUTAGE_NOTICE.update(outageNoticePayload);
                    }
                } else {
                    window.WTAI_OUTAGE_NOTICE.update(outageNoticePayload);
                }
            }
    
            var messageCallback = function (name, message) {
                if (!message) return;
    
                var encodedName = name;
                var encodedMsg = message.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                var messageEntry = createMessageEntry(encodedName, encodedMsg);

                //console.log( 'messageCallback: ' + name + ' >> ', messageEntry );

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

                if( WTAI_STREAMING_OBJ.storeID != streamStoreId && streamType != '9' ){
                    console.log('store id mismatch: ' + WTAI_STREAMING_OBJ.storeID + ' != ' + streamStoreId);
                    return;
                }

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
                    // Bypass if we are not on the same record type.
                    if( current_record_type != streamRecordType ){
                        return;
                    }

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

                    // Count the number of record ids in the request.
                    var total_record_ids = messageEntry.encodedMsg.total ? parseInt(messageEntry.encodedMsg.total) : 0;

                    if( total_record_ids <= 1 ){
                        is_doing_single_generate = true; // Lets take it as single generate.
                    }

                    console.log( 'start bulk generate text ' + requestID + ' > streamSubType: ' + streamSubType + ' > current_record_type: ' + current_record_type + ' > streamGenerationType: ' + streamRecordType + ' > total_record_ids: ' + total_record_ids );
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

                                        // Update bulk progress bar status.
                                        setBulkProgressBarStatus( messageEntry );

                                        // Update single generate label.
                                        setSingleGenerateLabel( messageEntry );                                        
                                    }
                                }
                                else{
                                    if( ! is_doing_single_generate ){
                                        setBulkGenerateCountsForOtherUser( messageEntry, streamSubType );
                                    } else {
                                        console.log('skipped, doing single generate');

                                        // Update bulk progress bar status.
                                        setBulkProgressBarStatus( messageEntry );

                                        // Update single generate label.
                                        setSingleGenerateLabel( messageEntry );
                                    }
                                }

                                setSingleGridKOLabel( messageEntry );
                            }
                        }     

                        if( is_doing_single_generate ){       
                            // Maybe display text completed popup.
                            if( requestStatus == 'Completed' || requestStatus == 'Cancelled' || requestStatus == 'Failed' ){
                                // TODO: Display text completed popup.
                                console.log('display text completed popup and its latest values');

                                $(document).trigger('wtaCompletedSingleGenerate', messageEntry);
                            } else if( requestStatus == 'Pending' || requestStatus == 'Running' ){
                                disableSinglePageCTAs( messageEntry );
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
                            
                            // Updating of single edit text.
                            if( streamData && streamFieldTypeID && match_stream_field ){
                                var eventInfo = streamData[streamFieldTypeID];

                                eventInfo.messageEntry = messageEntry;
        
                                $(document).trigger('wtaSingleGenerateStatusUpdate', eventInfo);
                            }

                            // Update grid values.
                            updateGridPartialTexts( messageEntry );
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
                        console.log( 'start keyword streaming version 2: TYPE 4 ' );
                        console.log( messageEntry );          
                        
                        $(document).trigger('wtaiProcessKeywordOptimization', messageEntry);

                        // Update grid values.
                        updateGridKODetails( messageEntry );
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
                    // Bypass if we are not on the same record type.
                    if( current_record_type != streamRecordType ){
                        return;
                    }

                    console.log( 'display custom notification ? > ' + streamType + ' >> ' + current_record_type + ' >> ' + streamRecordType );
                    console.log( messageEntry );

                    displayBulkTransferNotification( messageEntry );
                } else if( streamType == '9' ){
                    console.log( 'display outage notice ? > ' + streamType + ' >> subType: ' + streamSubType );
                    console.log( messageEntry );

                    handleOutageNoticeSignalR( messageEntry );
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
            var failedTransferIds = messageEntry.encodedMsg.failedTransferIds;

            if( bulk_total <= 0 ){
                console.log('skipped, bulk total is 0');
                // Close the bulk generate modal.
                return;
            }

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

            if( failedTransferIds.length > 0 ){
                bulk_failed = bulk_failed + failedTransferIds.length;
                bulk_success = bulk_success - failedTransferIds.length;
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

            if( requestStatus == 'Cancelling' ){
                parentContainer.find('.wtai-loading-details-container').addClass('wtai-bulk-cancelling');
            } else {
                parentContainer.find('.wtai-loading-details-container').removeClass('wtai-bulk-cancelling');
            }

            // Disable all single transfer for current user.
            $('.wtai-cwe-action-button-transfer').addClass('disabled_on_edit_button');

            parentContainer.find('.wtai-bulk-generate-warning-text').hide(); // Hide the warning text once successfully sent to the queue.

            hideNoticesForCurrentUser();

            // Lets make sure the bulk action is disabled.
            $('#bulk-action-selector-top').prop('disabled', true);
            $('.bulkactions .action').addClass('disabled');

            if( estimatedEndTime == null ) estimatedEndTime = '';
            if( startTime == null ) startTime = '';
            
            //console.log( 'estimatedEndTime', estimatedEndTime );

            // Calculate estimated time remaining in minutes.
            if( estimatedEndTime != '' && estimatedEndTime != 'null' && startTime != '' && startTime != 'null' && requestStatus != 'Cancelling' && requestStatus != 'Cancelled' ){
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
            
            if( requestStatus == 'Cancelling' ){
                parentContainer.find('.wtai-estimated-time').text('');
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
            
            if( requestStatus == 'Cancelling' || requestStatus == 'Cancelled' ){
                parentContainer.find('.wtai-bulk-generate-cancel').addClass('disabled');
            } else {
                if ( bulk_queued_ids.length > 0 ) {
                    parentContainer.find('.wtai-bulk-generate-cancel').removeClass('disabled');
                } else {
                    parentContainer.find('.wtai-bulk-generate-cancel').addClass('disabled');
                }
            }

            var type = 'generate';
            if( sub_type == '2' ){
                type = 'ko';

                setKOOnlyRowClass( messageEntry );
            }

            //console.log( 'current user sub_type' + sub_type + ' >> type' + type );

            // Set generating or KO label.
            setBulkGenerateLabel( parentContainer, type, requestStatus, sub_type );

            // Tag queued keyword analysis label per item.
            setQueuedKeywordAnalysisLabel( messageEntry );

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
            var bulk_running_ids = messageEntry.encodedMsg.runningIds;
            var requestID = messageEntry.encodedMsg.id;
            var estimatedEndTime = messageEntry.encodedMsg.estimatedEndTime;
            var startTime = messageEntry.encodedMsg.startTime;
            var sub_type = messageEntry.encodedMsg.subType;
            var failedTransferIds = messageEntry.encodedMsg.failedTransferIds;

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

            if( failedTransferIds.length > 0 ){
                bulk_failed = bulk_failed + failedTransferIds.length;
                bulk_success = bulk_success - failedTransferIds.length;
            }

            var is_done = false;
            if( bulk_completed >= bulk_total ){
                bulk_percentage = 100;
                is_done = true;
            }            

            if( parentContainer != null && parentContainer.length > 0 ){      
                parentContainer.find('.wtai-bulk-generate-warning-text').hide(); //Always hide the warning text for other users.
                
                parentContainer.find('.wtai-bulk-generate-cancel').addClass('disabled');
                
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

                    setKOOnlyRowClass( messageEntry );
                }

                if( requestStatus == 'Cancelling' ){
                    parentContainer.find('.wtai-loading-details-container').addClass('wtai-bulk-cancelling');
                } else {
                    parentContainer.find('.wtai-loading-details-container').removeClass('wtai-bulk-cancelling');
                }

                //console.log( 'other user sub_type' + sub_type + ' >> type' + type );                

                if( estimatedEndTime == null ) estimatedEndTime = '';
                if( startTime == null ) startTime = '';

                if( estimatedEndTime != '' && estimatedEndTime != 'null' && startTime != '' && startTime != 'null' && requestStatus != 'Cancelling' && requestStatus != 'Cancelled' ){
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

                if( requestStatus == 'Cancelling' ){
                    parentContainer.find('.wtai-estimated-time').text('');
                }

                // Set generating or KO label.
                setBulkGenerateLabel( parentContainer, type, requestStatus, sub_type );

                // Tag queued keyword analysis label per item.
                setQueuedKeywordAnalysisLabel( messageEntry );
            }                    
            
            // Update the minimized progressbar status.
            updateMinimizedProgressBar();

            $(document).trigger('wtaEnableWTAList', messageEntry);     
        }

        function setBulkGenerateLabel( parentContainer, type = 'generate', requestStatus, sub_type ){
            if( parentContainer.length <= 0 ){
                return;
            }

            if( parentContainer.find('.wtai-generate-headline-progress-txt').length <= 0 ){
                parentContainer.find('.wtai-bulk-generate-headline-txt').prepend('<span class="wtai-generate-headline-progress-txt"></span>');
            }

            parentContainer.find('.wtai-loading-header-number').show();

            if( type == 'generate' ){
                if( sub_type == '1' ){
                    if( requestStatus == 'Pending' ){
                        parentContainer.find('.wtai-generate-headline-progress-txt').html( WTAI_STREAMING_OBJ.generatingFullAutoTextPendingLabel );
                    } else {
                        parentContainer.find('.wtai-generate-headline-progress-txt').html( WTAI_STREAMING_OBJ.generatingFullAutoTextLabel );
                    }
                } else {
                    if( requestStatus == 'Pending' ){
                        parentContainer.find('.wtai-generate-headline-progress-txt').html( WTAI_STREAMING_OBJ.generatingTextPendingLabel );
                    } else {
                        parentContainer.find('.wtai-generate-headline-progress-txt').html( WTAI_STREAMING_OBJ.generatingTextLabel );
                    }
                }
                parentContainer.addClass('wtai-bulk-has-generate');
            } else if( type == 'ko' ){
                if( requestStatus == 'Pending' ){
                    parentContainer.find('.wtai-generate-headline-progress-txt').html( WTAI_STREAMING_OBJ.keywordAnalysisPendingLabel );
                } else {
                    parentContainer.find('.wtai-generate-headline-progress-txt').html( WTAI_STREAMING_OBJ.keywordAnalysisInProgressLabel );
                }
                
                parentContainer.addClass('wtai-bulk-has-ko');
            }

            if( requestStatus == 'Cancelling' ){
                //console.log('setBulkGenerateLabel Cancelling >> requestStatus', requestStatus, parentContainer.attr('data-user-email'));

                parentContainer.find('.wtai-loading-details-container').addClass('wtai-bulk-cancelling');
                parentContainer.find('.wtai-generate-headline-progress-txt').html( WTAI_STREAMING_OBJ.bulkCancellingText );
                
                parentContainer.find('.wtai-estimated-time').remove();
            }

            // Update the bulk progress bar notice label.
            updateBulkProgressBarNoticeLabel();
        }

        function setSingleGenerateLabel( messageEntry ){
            var requestID = messageEntry.encodedMsg.id;
            var requestStatus = messageEntry.encodedMsg.status;
            var subType = messageEntry.encodedMsg.subType;
            var total = parseInt( messageEntry.encodedMsg.total );
            var completedIds = messageEntry.encodedMsg.completedIds;
            var queuedIds = messageEntry.encodedMsg.queuedIds;
            var runningIds = messageEntry.encodedMsg.runningIds;

            if( total > 1){
                return;
            }   

            var current_record_id = 0;
            if( $('#wtai-edit-post-id').length > 0 && $('#wtai-edit-post-id').val() != '' ){
                current_record_id = $('#wtai-edit-post-id').val();
            }

            var is_record_found = false;
            if ( completedIds.length ) {
                $.each(completedIds, function (index, productID) {
                    if( parseInt(productID) == parseInt(current_record_id) ){
                        is_record_found = true;
                    }
                });
            }

            if ( runningIds.length ) {
                $.each(runningIds, function (index, productID) {
                    if( parseInt(productID) == parseInt(current_record_id) ){
                        is_record_found = true;
                    }
                });
            }

            if ( queuedIds.length ) {
                $.each(queuedIds, function (index, productID) {
                    if( parseInt(productID) == parseInt(current_record_id) ){
                        is_record_found = true;
                    } else {
                        if( wtaiGetRecordIDFromKOID(productID) == parseInt(current_record_id) ){
                            is_record_found = true;
                        }
                    }
                });
            }            

            var singleGenerateRequestId = $('#wtai-single-generate-request-id').val(); 

            if( requestID == singleGenerateRequestId || current_record_id == singleGenerateRequestId ){
                is_record_found = true;
            }

            // Check if the current record id is in the completed ids, queued ids, or running ids.
            if( ! is_record_found ){
                return;
            }

            //console.log( 'setSingleGenerateLabel', messageEntry );

            if( subType == '0' ){        
                if( $('.wtai-top-loader-current-status-txt').length > 0 ){
                    if( requestStatus == 'Pending' ){
                        $('.wtai-top-loader-current-status-txt').html( WTAI_STREAMING_OBJ.generatingTextPendingSingleLabel );
                    } else if( requestStatus == 'Running' ) {
                        $('.wtai-top-loader-current-status-txt').html( WTAI_STREAMING_OBJ.generatingTextLabel );
                    }
                }
            } else if( subType == '1' || subType == '2' ){
                if( $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').length > 0 ){
                    if( requestStatus == 'Pending' ){
                        $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').html(WTAI_STREAMING_OBJ.keywordAnalysisPendingLabel);
                        $('.wtai-keyword-optimization-status-wrap.wtai-notice-status-inprogress .wtai-keyword-optimization-status-inprogress-txt').text( WTAI_STREAMING_OBJ.gridKOOngoingPendingLabel );
                    } else if( requestStatus == 'Running' ) {
                        if( $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').hasClass('wtai-generating') == false ){
                            $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').html(WTAI_STREAMING_OBJ.keywordAnalysisInProgressLabel);
                            $('.wtai-keyword-optimization-status-wrap.wtai-notice-status-inprogress .wtai-keyword-optimization-status-inprogress-txt').html( WTAI_STREAMING_OBJ.keywordAnalysisInProgressLabel );
                        }                        
                    }
                }
            }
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
            var failedTransferIds = messageEntry.encodedMsg.failedTransferIds;
            var runningIds = messageEntry.encodedMsg.runningIds;
            var bulk_completed = parseInt(messageEntry.encodedMsg.completed);
            var bulk_total = parseInt(messageEntry.encodedMsg.total);
            var bulk_percentage = bulk_total > 0 ? (bulk_completed / bulk_total) * 100 : 0;
            if (bulk_completed >= bulk_total && bulk_total > 0) {
                bulk_percentage = 100;
            } 

            // Merge the failedTransferIds with the failedIds.
            failedIds = failedIds.concat(failedTransferIds);

            var totalCompleted = completedIds.length;
            var totalFailed = failedIds.length;

            if( requestStatus == 'Failed' || requestStatus == 'Completed' ) {
                totalFailed = totalFailed + queuedIds.length + runningIds.length;
                totalCompleted = total - totalFailed;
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
            wrapper.find('.wtai-action-bulk-generate').removeClass('disabled').removeClass('wtai-bulk-generate-cancel');
            wrapper.find('.wtai-action-bulk-generate').addClass('wtai-bulk-generate-submit');
            wrapper.find('.wtai-action-bulk-generate').addClass('button-primary');
            wrapper.find('.wtai-action-bulk-generate').removeClass('disabled').html(WTAI_STREAMING_OBJ.okText);
            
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

                // Enable all single transfer for current user.
                $('.wtai-cwe-action-button-transfer').removeClass('disabled_on_edit_button');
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
                // Update the counter.
                var successCounterText = '';
                var failedCounterText = '';

                if( totalCompleted > 0 ){
                    successCounterText = '<span class="wtai-bulk-ko-completed-count">' + totalCompleted + ' ' + WTAI_STREAMING_OBJ.successfulText1 + '</span>';
                }

                if( totalFailed > 0 ){
                    failedCounterText = '<span class="wtai-bulk-ko-failed-count">' + totalFailed + ' ' + WTAI_STREAMING_OBJ.failedText1 + '</span>';
                }

                var finalCounterText = '';
                if( successCounterText != '' && failedCounterText != '' ){
                    finalCounterText = successCounterText + ' ' + WTAI_STREAMING_OBJ.andText1 + ' ' + failedCounterText;
                } else if( successCounterText != '' ){
                    finalCounterText = successCounterText;
                } else if( failedCounterText != '' ){
                    finalCounterText = failedCounterText;
                }

                wrapper.find('.wtai-loading-header-number').html(finalCounterText);

                // Remove the estimated time.
                wrapper.find('.wtai-estimated-time').remove();   
    
                wrapper.removeClass('wtai-ongoing').addClass('wtai-done');
            }     
            
            // Set the width of the main loading bar.
            wrapper.find('.wtai-main-loading').css('width', bulk_percentage + '%');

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
                syncGridTitleDisabledState();
            }

            if( total > 1 ){
                // Handling if edit page is opened.
                $(document).trigger('wtaiKODoneSingleGeneration.wtai', messageEntry);
            }

            // Update the bulk progress bar notice label.
            updateBulkProgressBarNoticeLabel();

            // Clear bulk request id
            $('.wtai-bulk-request-id').val('');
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
            var skippedIds = Array.isArray(messageEntry.encodedMsg.skippedIds) ? messageEntry.encodedMsg.skippedIds : [];

            // Debug only while waiting for the API to be updated.
            //skippedIds = ['11339', '11337', '11336'];
            // Remove the skipped ids from the failed ids.
            //failedIds = failedIds.filter(id => !skippedIds.includes(id));

            if( failedIds.length == totalToTransfer){
                requestStatus = 'Failed';
            }

            if( skippedIds.length == totalToTransfer){
                requestStatus = 'Failed';
            }

            var totalCompleted = completedIds.length;
            var totalFailed = failedIds.length;
            var totalSkipped = skippedIds.length;

            var successIds = [];
            // Remove the failed ids and skipped ids from the completed ids.
            $.each(completedIds, function (index, productID) {
                if (failedIds.indexOf(productID) === -1 && skippedIds.indexOf(productID) === -1) {
                    successIds.push(productID);
                }
            });

            var totalSuccess = successIds.length;

            if( requestStatus == 'Failed' ) {
                totalFailed = totalFailed + queuedIds.length + runningIds.length;
            }

            if( requestStatus == 'Running' ){
                statusDisplay = WTAI_STREAMING_OBJ.bulktransferOngoingText;
            } else if( requestStatus == 'Pending' ){
                statusDisplay = WTAI_STREAMING_OBJ.bulktransferPendingText;
            } else if( requestStatus == 'Completed' ){
                statusDisplay = WTAI_STREAMING_OBJ.bulktransferDoneText;

                if( totalFailed > 0 ){
                    statusDisplay = WTAI_STREAMING_OBJ.failedTextLabel;
                }
            } else if( requestStatus == 'Failed' ){
                statusDisplay = WTAI_STREAMING_OBJ.failedTextLabel;                              
            } else if( requestStatus == 'Cancelling' ){
                statusDisplay = WTAI_STREAMING_OBJ.bulkCancellingText;                              
            }

            if( totalSkipped == totalToTransfer ){
                statusDisplay = WTAI_STREAMING_OBJ.allSkippedTextLabel;
            }

            // Handling for the completed counter display.
            if( requestStatus == 'Cancelled' || requestStatus == 'Failed' || requestStatus == 'Completed' || totalCompleted >= totalToTransfer ){
                if( totalSuccess >= totalToTransfer ){
                    completedCounterDisplay = '<span>';
                        completedCounterDisplay += '<span class="wtai-loading-header-number-start">';
                            completedCounterDisplay += '<span class="wtai-bulk-ko-completed-count">' + totalSuccess + ' ' + WTAI_STREAMING_OBJ.successfulText1 + '</span>';
                        completedCounterDisplay += '</span>';
                    completedCounterDisplay += '</span>';
                } else {
                    completedCounterDisplay = '<span>';
                        completedCounterDisplay += '<span class="wtai-loading-header-number-start">';
                      
                        var parts = [];
                      
                        if (totalSuccess > 0) {
                          parts.push(
                            '<span class="wtai-bulk-ko-completed-count">' +
                              totalSuccess + ' ' + WTAI_STREAMING_OBJ.successfulText1 +
                            '</span>'
                          );
                        }
                      
                        if (totalSkipped > 0) {
                          parts.push(
                            '<span class="wtai-bulk-ko-skipped-count">' +
                              totalSkipped + ' ' + WTAI_STREAMING_OBJ.skippedText1 +
                            '</span>'
                          );
                        }
                      
                        if (totalFailed > 0) {
                          parts.push(
                            '<span class="wtai-bulk-ko-failed-count">' +
                              totalFailed + ' ' + WTAI_STREAMING_OBJ.failedText1 +
                            '</span>'
                          );
                        }
                      
                        if (parts.length === 1) {
                          completedCounterDisplay += parts[0];
                        } else if (parts.length === 2) {
                          completedCounterDisplay += parts[0] + ' ' + WTAI_STREAMING_OBJ.andText1 + ' ' + parts[1];
                        } else if (parts.length >= 3) {
                            completedCounterDisplay += parts.slice(0, -1).join(', ') + ', ' + WTAI_STREAMING_OBJ.andText1 + ' ' + parts[parts.length - 1];
                        }
                      
                        completedCounterDisplay += '</span>';
                    completedCounterDisplay += '</span>';
                }
            } else {
                // Handling for ongoing request display.
                if( totalCompleted < totalToTransfer && totalFailed > 0 ) {
                    completedCounterDisplay = '<span>';
                        completedCounterDisplay += '<span class="wtai-loading-header-number-start">';
                            completedCounterDisplay += '<span class="wtai-bulk-ko-processed-count">' + totalCompleted + '</span> / <span class="wtai-bulk-ko-total-count">'+ totalToTransfer +'</span> ' + WTAI_STREAMING_OBJ.processedText1;
                        completedCounterDisplay += '</span>';
                        completedCounterDisplay += '<span class="wtai-loading-header-number-end">';
                            completedCounterDisplay += ' ' + WTAI_STREAMING_OBJ.andText1 + ' ';
                            completedCounterDisplay += '<span class="wtai-bulk-ko-failed-count">' + totalFailed + ' ' + WTAI_STREAMING_OBJ.failedText1 + '</span>';
                        completedCounterDisplay += '</span>';
                    completedCounterDisplay += '</span>';
                } else if( totalCompleted < totalToTransfer && totalFailed <= 0 ) {
                    completedCounterDisplay = '<span>';
                        completedCounterDisplay += '<span class="wtai-loading-header-number-start">';
                            completedCounterDisplay += '<span class="wtai-bulk-ko-processed-count">' + totalCompleted + '</span> / <span class="wtai-bulk-ko-total-count">'+ totalToTransfer +'</span> ' + WTAI_STREAMING_OBJ.processedText1;
                        completedCounterDisplay += '</span>';
                    completedCounterDisplay += '</span>';
                }
            }

            var isOwnJob = false;
            if( broadcastUserEmail == WTAI_STREAMING_OBJ.userEmail ){
                isOwnJob = true;

                hideNoticesForCurrentUser();
            }

            syncSingleTransferProgressState( totalToTransfer, requestStatus, isOwnJob );

            if( isOwnJob ){
                // Lets check handling for 1 items. The progress bar should only appear when we are doing bulk generation.
                if( totalToTransfer == 1 ){
                    if( $('.bulkactions .action').hasClass('disabled') == false ){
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

            var wrapper = $('.wtai-loading-estimate-time-container-transfer[data-user-email="' + broadcastUserEmail + '"]');

            if( wrapper.length == 0 ){
                return;
            }

            wrapper.find('.wtai-loading-header-number').show();

            wrapper.find('.wtai-action-bulk-transfer').hide();
            wrapper.find('.wtai-action-bulk-transfer-cancel').show();

            if( requestStatus == 'Cancelling' ){
                wrapper.find('.wtai-action-bulk-transfer-cancel').addClass('disabled');
                wrapper.find('.wtai-bulk-generate-headline-txt .wtai-generate-headline-progress-txt').html(statusDisplay);

                wrapper.find('.wtai-loading-details-container').addClass('wtai-bulk-cancelling');
            } else {
                wrapper.find('.wtai-bulk-generate-headline-txt .wtai-generate-headline-progress-txt').html(statusDisplay);
                wrapper.find('.wtai-bulk-transfer-warning-text').html(statusDisplaySub);
            }            

            if( isOwnJob ){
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

            if( isOwnJob ){
                if( requestStatus == 'Cancelling' || requestStatus == 'Cancelled' ){
                    wrapper.find('.wtai-action-bulk-transfer-cancel').addClass('disabled');
                } else {
                    if( queuedIds.length > 0 ){
                        // Disable the Cancel button.
                        wrapper.find('.wtai-action-bulk-transfer-cancel').removeClass('disabled');
                    } else {
                        wrapper.find('.wtai-action-bulk-transfer-cancel').addClass('disabled');
                    }      
                }
            } else {
                wrapper.find('.wtai-action-bulk-transfer-cancel').addClass('disabled');
            }

            wrapper.find('.wtai-main-loading').css('width', bulk_percentage + '%');
            wrapper.find('.wtai-generate-username').text(broadcastUserEmail);

            if( completedCounterDisplay != '' ){
                wrapper.find('.wtai-loading-header-number').html(completedCounterDisplay);
            }

            // Handling for Done jobs.
            if( requestStatus == 'Completed' || requestStatus == 'Cancelled' || requestStatus == 'Failed' ){
                if( requestStatus == 'Failed' || bulk_failed > 0 ){
                    wrapper.find('.wtai-loading-details-container').addClass('wtai-bulk-error');
                    wrapper.find('.wtai-loading-details-container').addClass('wtai-failed');
                }

                $('.wtai-global-loader').removeClass('wtai-is-active');
                $('.wtai-ai-logo').removeClass('wtai-hide');
                $('.wtai-top-loader-current-status-txt').html('');  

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
                wrapper.find('.wtai-action-bulk-transfer').removeClass('disabled');
                wrapper.find('.wtai-action-bulk-transfer').removeClass('bulk-transfer-ok-btn-hidden').show();

                wrapper.find('.wtai-action-bulk-transfer').show();
                wrapper.find('.wtai-action-bulk-transfer-cancel').hide();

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

                $('.wtai-bulk-request-id').val('');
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

        // Update grid partial text.
        function updateGridPartialTexts( messageEntry ){
            var requestStatus = messageEntry.encodedMsg.status;
            var recordId = messageEntry.encodedMsg.recordId;
            var value = messageEntry.encodedMsg.value;
            var type_id = messageEntry.encodedMsg.streamFieldTypeID;
            var sub_type = messageEntry.encodedMsg.subType;

            if( requestStatus == 'Completed' && value !== null && value !== undefined ){
                if ($('#the-list #wtai-table-list-' + recordId).length) {
                    //console.log( 'Updating grid partial text for recordId: ' + recordId + ' and type_id: ' + type_id + ' with value: ' + value );
                    $('#the-list #wtai-table-list-' + recordId).find('.column-wtai_' + type_id).text( value );
                    $('#the-list #wtai-table-list-' + recordId).find('.column-wtai_' + type_id).attr( 'data-text', '' );

                    $('#the-list #wtai-table-list-' + recordId).removeClass('wtai-processing');
                    $('#the-list #wtai-table-list-' + recordId).removeClass('wtai-ko-processing');
                    $('#the-list #wtai-table-list-' + recordId).find('.wtai-cwe-selected').prop('disabled', false);
                    $('#the-list #wtai-table-list-' + recordId).find('.wtai_title > a.wtai-cwe-action-title').removeClass('disabled_on_edit_button');
                    $('#the-list #wtai-table-list-' + recordId).find('.wtai-cwe-action-button.generate').addClass('wtai-disabled-button');
                    $('#the-list #wtai-table-list-' + recordId).find('.transfer_feature').removeClass('wtai-disabled-button');
                }
            }

            if( requestStatus == 'Completed' && sub_type == '2' ){
                if ($('#the-list #wtai-table-list-' + recordId).length) {
                    $('#the-list #wtai-table-list-' + recordId).removeClass('wtai-processing');
                    $('#the-list #wtai-table-list-' + recordId).removeClass('wtai-ko-processing');
                    $('#the-list #wtai-table-list-' + recordId).find('.wtai-cwe-selected').prop('disabled', false);
                    $('#the-list #wtai-table-list-' + recordId).find('.wtai_title > a.wtai-cwe-action-title').removeClass('disabled_on_edit_button');
                    $('#the-list #wtai-table-list-' + recordId).find('.wtai-cwe-action-button.generate').removeClass('wtai-disabled-button');
                    $('#the-list #wtai-table-list-' + recordId).find('.transfer_feature').removeClass('wtai-disabled-button');
                }
            }
        }

        function updateGridKODetails( messageEntry ){
            var requestStatus = messageEntry.encodedMsg.status;
            var recordId = messageEntry.encodedMsg.recordId;
            var trafficPotential = messageEntry.encodedMsg.trafficPotential;
            var optimizingKeywords = messageEntry.encodedMsg.optimizingKeywords;

            if( requestStatus == 'Completed' ){
                if( $('#the-list #wtai-table-list-' + recordId).length ){
                    if( trafficPotential !== null && trafficPotential !== undefined ){
                        $('#the-list #wtai-table-list-' + recordId).find('.column-wtai_traffic_potential .wtai-traffic-potential-wrap').text( trafficPotential );
                        $('#the-list #wtai-table-list-' + recordId).find('.column-wtai_traffic_potential .wtai-traffic-potential-wrap').addClass('wtai-has-data');
                    }
        
                    if( optimizingKeywords !== null && optimizingKeywords !== undefined ){
                        $('#the-list #wtai-table-list-' + recordId).find('.column-wtai_target_keywords .wtai-target-keywords-wrap').text( optimizingKeywords );
                    }

                    $('#the-list #wtai-table-list-' + recordId).removeClass('wtai-ko-processing');
                    $('#the-list #wtai-table-list-' + recordId).find('.wtai_title > a.wtai-cwe-action-title').removeClass('disabled_on_edit_button');

                    if( $('#the-list #wtai-table-list-' + recordId).hasClass('wtai-ko-only-processing') ){
                        $('#the-list #wtai-table-list-' + recordId).removeClass('wtai-ko-only-processing');
                        $('#the-list #wtai-table-list-' + recordId).removeClass('wtai-processing');
                        $('#the-list #wtai-table-list-' + recordId).find('.wtai-cwe-selected').prop('disabled', false);
                        $('#the-list #wtai-table-list-' + recordId).find('.wtai-cwe-action-button.generate').removeClass('wtai-disabled-button');
                        $('#the-list #wtai-table-list-' + recordId).find('.transfer_feature').removeClass('wtai-disabled-button');
                    }
                }
            }           
        }

        function setKOOnlyRowClass( messageEntry ){
            var runningIds = messageEntry.encodedMsg.runningIds;
            var queuedIds = messageEntry.encodedMsg.queuedIds;
            var completedIds = messageEntry.encodedMsg.completedIds;
            var failedIds = messageEntry.encodedMsg.failedIds;

            if( runningIds.length ){
                $.each(runningIds, function (index, productID) {
                    if ($('#the-list #wtai-table-list-' + productID).length && ! $('#the-list #wtai-table-list-' + productID).hasClass('wtai-ko-only-processing') ) {
                        $('#the-list #wtai-table-list-' + productID).addClass('wtai-ko-only-processing');
                    }
                });
            }

            if( queuedIds.length ){
                $.each(queuedIds, function (index, productID) {
                    if ($('#the-list #wtai-table-list-' + productID).length && ! $('#the-list #wtai-table-list-' + productID).hasClass('wtai-ko-only-processing') ) {
                        $('#the-list #wtai-table-list-' + productID).addClass('wtai-ko-only-processing');
                    }
                });
            }
        }

        function setQueuedKeywordAnalysisLabel( messageEntry ){
            var queuedIds = messageEntry.encodedMsg.queuedIds;

            var sub_type = parseInt(messageEntry.encodedMsg.subType);
            var type = parseInt(messageEntry.encodedMsg.type);

            if( ( sub_type == 1 || sub_type == 2 ) ){
                if( queuedIds.length > 0 ){
                    $.each(queuedIds, function (index, productID) {
                        if ($('#the-list #wtai-table-list-' + productID).length) {
                            var $tr = $('#wtai-table-list-' + productID);
                            $tr.addClass('wtai-ko-processing');
                            $tr.find('.wtai-cwe-selected').prop('disabled', true);
                            $tr.find('.wtai_title > a.wtai-cwe-action-title').addClass('disabled_on_edit_button');
                            $tr.find('.wtai-ko-grid-status-text').text(WTAI_STREAMING_OBJ.gridKOOngoingPendingLabel);
                            $tr.find('.wtai-ko-grid-status-text').addClass('wtai-ko-grid-status-in-progress');
                        }
                    });
                }
            }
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

        function disableSinglePageCTAs( messageEntry ){
            var requestID = messageEntry.encodedMsg.id;
            var requestStatus = messageEntry.encodedMsg.status;
            var subType = messageEntry.encodedMsg.subType;
            var total = parseInt( messageEntry.encodedMsg.total );
            var completedIds = messageEntry.encodedMsg.completedIds;
            var queuedIds = messageEntry.encodedMsg.queuedIds;
            var runningIds = messageEntry.encodedMsg.runningIds;

            if( total > 1){
                return;
            }   

            var current_record_id = 0;
            if( $('#wtai-edit-post-id').length > 0 && $('#wtai-edit-post-id').val() != '' ){
                current_record_id = $('#wtai-edit-post-id').val();
            }

            var is_record_found = false;
            if ( completedIds.length ) {
                $.each(completedIds, function (index, productID) {
                    if( parseInt(productID) == parseInt(current_record_id) ){
                        is_record_found = true;
                    }
                });
            }

            if ( runningIds.length ) {
                $.each(runningIds, function (index, productID) {
                    if( parseInt(productID) == parseInt(current_record_id) ){
                        is_record_found = true;
                    }
                });
            }

            if ( queuedIds.length ) {
                $.each(queuedIds, function (index, productID) {
                    if( parseInt(productID) == parseInt(current_record_id) ){
                        is_record_found = true;
                    }
                });
            }            

            const currentRecordId = parseInt($('#wtai-edit-post-id').val(), 10) || 0;
            const singleGenerateRequestId = ($('#wtai-single-generate-request-id').val() || '').trim();
            const hasSingleRequestId = singleGenerateRequestId !== '';
            const requestIdMatches = hasSingleRequestId && String(requestID) === singleGenerateRequestId;
            const recordIdMatches = currentRecordId > 0 && Number.isFinite(Number(singleGenerateRequestId)) &&
                                    currentRecordId === Number(singleGenerateRequestId);

            if (requestIdMatches || recordIdMatches) {
                is_record_found = true;
            }

            // Check if the current record id is in the completed ids, queued ids, or running ids.
            if( ! is_record_found ){
                return;
            }

            //console.log('disableSinglePageCTAs', requestID, singleGenerateRequestId, current_record_id, is_record_found);

            $('.wtai-global-loader').addClass('wtai-is-active');
            $('.wtai-ai-logo').addClass('wtai-hide');

            // Disable CTAs.
            $('.wtai-page-generate-all').addClass('wtai-generating');
            $('.wtai-page-generate-all').addClass('wtai-force-disabled');
            $('.wtai-view-current-pipeline-btn').addClass('wtai-force-disabled');
            $('.wtai-restart-keyword-analysis-btn').addClass('wtai-force-disabled');
            $('.wtai-bulk-button-text').addClass('wtai-force-disabled');
            $('.wtai-bulk-button-text').addClass('disabled');
            $('.wtai-bulk-button-text').addClass('wtai-disabled-during-generation');
            $('.wtai-single-transfer-btn').addClass('wtai-force-disabled');
            $('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
            $('.wtai-keyword-optimization-start-analysis-btn ').addClass('wtai-force-disabled');
        }

        function setSingleGridKOLabel( messageEntry ){
            var requestStatus = messageEntry.encodedMsg.status;
            var subType = messageEntry.encodedMsg.subType;
            var total = parseInt( messageEntry.encodedMsg.total );
            var queuedIds = messageEntry.encodedMsg.queuedIds;

            if( total > 1){
                return;
            }  

            //console.log('setSingleGridKOLabel', requestStatus, subType, total, queuedIds);

            if( requestStatus == 'Pending' && queuedIds.length > 0 && ( subType == 1 || subType == 2 ) ){
                $.each(queuedIds, function (index, record_id) {
                    if ($('.wtai-list-table tbody tr#wtai-table-list-' + record_id).length <= 0) {
                        record_id = wtaiGetRecordIDFromKOID(record_id);
                    }

                    if ($('.wtai-list-table tbody tr#wtai-table-list-' + record_id).length > 0) {
                        var $koRow = $('.wtai-list-table tbody tr#wtai-table-list-' + record_id);
                        $koRow.addClass('wtai-ko-processing');
                        $koRow.find('.wtai-cwe-selected').prop('disabled', true);
                        $koRow.find('.wtai_title > a.wtai-cwe-action-title').addClass('disabled_on_edit_button');
                        $koRow.find('.wtai-ko-grid-status-text').text(WTAI_STREAMING_OBJ.gridKOOngoingPendingLabel);
                        $koRow.find('.wtai-ko-grid-status-text').addClass('wtai-ko-grid-status-in-progress');
                    }
                });
            }
        }

        function setBulkProgressBarStatus( messageEntry ){
            var bulk_queued_ids = Array.isArray(messageEntry.encodedMsg.queuedIds)
                ? messageEntry.encodedMsg.queuedIds
                : [];

            var bulk_failed = parseInt(messageEntry.encodedMsg.failed);
            var bulk_completed = parseInt(messageEntry.encodedMsg.completed);
            var bulk_total = parseInt(messageEntry.encodedMsg.total);
            var bulk_percentage = bulk_total > 0 ? (bulk_completed / bulk_total) * 100 : 0;
            if (bulk_total > 0 && bulk_completed >= bulk_total) {
                bulk_percentage = 100;
            }          

            var failedTransferIds = Array.isArray(messageEntry.encodedMsg.failedTransferIds)
                ? messageEntry.encodedMsg.failedTransferIds
                : [];
                
            var bulk_success = parseInt( bulk_completed ) - parseInt( bulk_failed );

            if( failedTransferIds.length > 0 ){
                bulk_failed = bulk_failed + failedTransferIds.length;
                bulk_success = bulk_success - failedTransferIds.length;
            }
            
            var requestStatus = messageEntry.encodedMsg.status;
            var requestID = messageEntry.encodedMsg.id;
            var estimatedEndTime = messageEntry.encodedMsg.estimatedEndTime;
            var startTime = messageEntry.encodedMsg.startTime;
            
            var remaining_items = bulk_total - bulk_completed;

            var parentContainer = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container[data-request-id="' + requestID + '"]');

            //console.log('setBulkProgressBarStatus > parentContainer: ', parentContainer.length);
            
            if( parentContainer.length > 0 ){
                if( estimatedEndTime == null ) estimatedEndTime = '';
                if( startTime == null ) startTime = '';

                //console.log('setBulkProgressBarStatus > check 1');

                // Calculate estimated time remaining in minutes.
                if( bulk_total > 0 && estimatedEndTime != '' && estimatedEndTime != 'null' && startTime != '' && startTime != 'null' && requestStatus != 'Cancelling' && requestStatus != 'Cancelled' ){
                    //console.log('setBulkProgressBarStatus > check 2a');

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

                    //console.log('setBulkProgressBarStatus > check 2b');
                }        
                
                if( requestStatus == 'Cancelling' ){
                    parentContainer.find('.wtai-estimated-time').text('');
                }

                //console.log('setBulkProgressBarStatus > check 3');

                parentContainer.attr('data-user-email', messageEntry.encodedMsg.userName);

                // Set the width of the main loading bar.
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

                //console.log('setBulkProgressBarStatus > check 4');

                if( requestStatus == 'Cancelling' || requestStatus == 'Cancelled' ){
                    parentContainer.find('.wtai-bulk-generate-cancel').addClass('disabled');
                } else {
                    if ( bulk_queued_ids.length > 0 ) {
                        parentContainer.find('.wtai-bulk-generate-cancel').removeClass('disabled');
                    } else {
                        parentContainer.find('.wtai-bulk-generate-cancel').addClass('disabled');
                    }
                }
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
    });

    $(document).on('wtaiMaybeReconnectSignalR.wtai', function (e) {
        console.log('wtaiMaybeReconnectSignalR', e);
        wtaStream.maybeReconnect();
    });

    $(window).on('beforeunload', destroyWTAI);
});

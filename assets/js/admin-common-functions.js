/* jshint -W065 */
/* jshint -W117 */
/* jshint -W119 */
/* jshint -W069 */
/* jshint -W024 */
/* jshint -W062 */
/* jshint -W116 */
/* jshint -W004 */
/* jshint -W083 */

// Note: Common function
function wtaiCleanUpHtmlString(html) {
    // Create a new HTML document
    var doc = document.implementation.createHTMLDocument();

    // Remove script elements
    var scripts = doc.getElementsByTagName('script');
    while (scripts[0]) {
        scripts[0].parentNode.removeChild(scripts[0]);
    }

    // Remove style elements
    var styles = doc.getElementsByTagName('style');
    while (styles[0]) {
        styles[0].parentNode.removeChild(styles[0]);
    }

    // Set the document's body innerHTML to the provided HTML
    doc.body.innerHTML = html;

    // Get the cleaned HTML from the document body
    var cleanedHtml = doc.body.innerHTML;

    return cleanedHtml;
}   

// Note: Common function
function wtaiRemoveLastBr(str) {
    var lastIndex = str.lastIndexOf("<br>");
    if (lastIndex !== -1) {
        return str.slice(0, lastIndex) + str.slice(lastIndex + 4);
    } else {
        return str;
    }
}

// Note: Common function
function wtaiRemoveTags(str) {
    if ((str===null) || (str===''))
        return false;
    else
        str = str.toString();
    
    // First, decode HTML entities (including &nbsp;, &amp;, &lt;, etc.)
    str = str.replace(/&nbsp;/gi, ' ')
             .replace(/&amp;/gi, '&')
             .replace(/&lt;/gi, '<')
             .replace(/&gt;/gi, '>')
             .replace(/&quot;/gi, '"')
             .replace(/&#39;/gi, "'")
             .replace(/&apos;/gi, "'");
    
    // Replace block elements with spaces to prevent word concatenation
    str = str.replace(/<\/(div|p|h[1-6]|li|section|article|header|footer|main|aside|br)>/gi, ' ');
    // Replace line break elements with spaces
    str = str.replace(/<br\s*\/?>/gi, ' ');
    // Remove all remaining HTML tags
    str = str.replace(/(<([^>]+)>)/ig, ' ');
    
    // Clean up multiple spaces and trim
    return str.replace(/\s+/g, ' ').trim();
}

// Note: Common function
function wtaiGetWordsArray(text = '' ){
        
    text = wtaiRemoveTags(text);

    if( ! text ){
        return [];
    }
    
    var words = text.toLowerCase().match(/\b(?:[\w'‘’′]+(?:[.-][\w'‘’′]+)*|[\w'‘’′]+)\b/g);

    if (words === null) return [];

    return words;
}

// Note: Common function
function wtaiGetWordsCaseInsensitiveArray(text) {
    var words = [];
    try{
        text = text.replace(/'/g, ''); // Remove all single quotes

        // Match words with Unicode characters
        words = text.match(/\b[\p{L}\p{M}]+(?:[.-][\p{L}\p{M}]+)*|\p{L}+\b/gu);
        if (words === null){
            words = [];
        } 
    } catch(error){
        //console.error('Error in wtaiGetWordsCaseInsensitiveArray:', error);
    }

    return words;
}

// Note: Common function
function wtaiTypeWriterHTMLBox( elem, string, i = 0, speed = 50 ) {
    if (i < string.length) {
        elem.html( elem.html() + string.charAt(i) );
        i++;
        setTimeout(wtaiTypeWriterHTMLBox, speed, elem, string, i, speed );
    }
}

// Note: Common function
function wtaiRemoveLastPipe(str) {
    if (str.endsWith('|')) {
        return str.slice(0, str.lastIndexOf('|'));
    }
    return str;
}

function wtaiTypeWriterTextBox( elem, string, i = 0, speed = 50 ) {
    if (i < string.length) {
        elem.val( elem.val() + string.charAt(i) );
        i++;
        setTimeout(wtaiTypeWriterTextBox, speed, elem, string, i, speed );
    }
    else{
        elem.trigger('change');
    }
}

function wtaiRemoveHtmlTags(str) {
    return str.replace(/<\/?[^>]+(>|$)/g, "");
}

function wtaiAreEqualIgnoringWhitespaceAndNewline(str1, str2) {
    // Remove all whitespace and newline characters from both strings
    const cleanStr1 = str1.replace(/[\s\n]/g, '');
    const cleanStr2 = str2.replace(/[\s\n]/g, '');

    // Compare the cleaned strings
    return cleanStr1 === cleanStr2;
}

function wtaiContainsHtmlUsingDOMParser(str) {
    const parser = new DOMParser();
    const doc = parser.parseFromString(str, 'text/html');
    return doc.body.children.length > 0;
}

function wtaifindDifferencesInHtmlStrings(str1, str2) {
    let diffHTML = '';
    let maxLength = Math.max(str1.length, str2.length);

    for (let i = 0; i < maxLength; i++) {
        if (str1[i] !== str2[i]) {
            diffHTML += `<span class="diff">${str2[i] ? str2[i] : ''}</span>`;
        } else {
            diffHTML += str2[i] ? str2[i] : '';
        }
    }

    return diffHTML;
}

function wtaiAreHtmlStringsEqual(str1, str2, display_log = false) {
    // Normalize inputs with error handling
    try {
        str1 = wtaiNormalizeHTML(str1 || '');
    } catch (err) {
        console.warn('Error normalizing str1:', err);
        str1 = '';
    }

    try {
        str2 = wtaiNormalizeHTML(str2 || '');
    } catch (err) {
        console.warn('Error normalizing str2:', err);
        str2 = '';
    }

    // Helper function to normalize CSS styles
    const normalizeStyles = (styleString) => {
        if (!styleString || styleString.trim() === '') {
            return '';
        }
        
        const properties = {};
        const rules = styleString.split(';');
        
        // Properties to skip during normalization
        const skipProperties = ['text-shadow', 'transform', 'box-shadow'];
        const skipPropertyValues = {
            'display': ['inline-block'],
            'list-style-type': ['none']
        };
        
        rules.forEach(rule => {
            const trimmed = rule.trim();
            if (!trimmed || !trimmed.includes(':')) {
                return;
            }
            
            const [property, value] = trimmed.split(':', 2);
            if (!property || !value) {
                return;
            }
            
            const propName = property.trim().toLowerCase();
            const propValue = value.trim();
            
            // Skip certain properties
            if (skipProperties.includes(propName)) {
                return;
            }
            
            // Skip certain property-value combinations
            if (skipPropertyValues[propName]?.includes(propValue)) {
                return;
            }
            
            // Normalize hex colors to lowercase
            const normalizedValue = propValue.replace(/#[0-9A-Fa-f]{3,6}/gi, (match) => {
                return match.toLowerCase();
            });
            
            properties[propName] = normalizedValue;
        });
        
        // Sort properties for consistent comparison
        return Object.keys(properties)
            .sort()
            .map(prop => `${prop}:${properties[prop]}`)
            .join(';');
    };

    // Helper function to normalize list structures
    const normalizeListStructure = (html) => {
        return html
            .replace(/<br\s*\/?>/gi, '<br>')
            .replace(/\s*<br>\s*/gi, '<br>')
            .replace(/(<br>){2,}/gi, '<br>');
    };

    // Main normalization function
    const normalizeHtml = (str) => {
        if (typeof str !== 'string') {
            return '';
        }
        
        return str
            // Remove srcset attributes
            .replace(/srcset="[^"]*"/gi, '')
            
            // Remove alt attributes from img tags (ignore alt text differences)
            .replace(/\s+alt="[^"]*"/gi, '')
            
            // Remove data-wtai-image-id attributes (ignore these differences)
            .replace(/\s+data-wtai-image-id="[^"]*"/gi, '')
            
            // Normalize HTML entities
            .replace(/&nbsp;/g, ' ')
            
            // Normalize line breaks
            .replace(/<br\s*\/?>/gi, '<br>')
            .replace(/\s*(<br>)\s*/gi, '$1')
            
            // Remove emojis and special Unicode characters
            .replace(/[\u{1F000}-\u{1F9FF}]|[\u{2600}-\u{27BF}]|[\u{FE00}-\u{FE0F}]|[\u{20D0}-\u{20FF}]|[\u{E000}-\u{F8FF}]/gu, '')
            .replace(/\u200D/gu, '') // Zero-width joiner
            .replace(/[\u2000-\u206F]/gu, ' ') // Unicode spaces
            
            // Remove emoji image tags
            .replace(/<img[^>]*class="emoji"[^>]*>/gi, '')
            .replace(/<img[^>]*data-wp-emoji[^>]*>/gi, '')
            .replace(/<img\s*>/gi, '')
            
            // Normalize whitespace between tags
            .replace(/>\s+</g, '><')
            .replace(/\s+/g, ' ')
            
            // Remove trailing spaces before closing > in tags
            .replace(/([^>])\s+>/g, '$1>')
            
            // Normalize style attributes
            .replace(/style="([^"]*)"/gi, (match, styleContent) => {
                const normalizedStyles = normalizeStyles(styleContent);
                return normalizedStyles ? `style="${normalizedStyles}"` : '';
            })
            
            // Remove empty tags with only whitespace
            .replace(/<(\w+)[^>]*>\s*<\/\1>/gi, '')
            .replace(/<(\w+)\s+>/gi, '<$1>') // Remove spaces before closing >
            
            // Normalize list structures
            .replace(/<ul[^>]*>.*?<\/ul>/gis, (match) => normalizeListStructure(match))
            
            .trim();
    };

    // Preserve leading/trailing spaces
    const preserveLeadingTrailingSpaces = (str) => {
        if (typeof str !== 'string') {
            return '';
        }
        
        const leadingSpaces = (str.match(/^\s*/) || [''])[0];
        const trailingSpaces = (str.match(/\s*$/) || [''])[0];
        const normalizedHtml = normalizeHtml(str);
        
        return leadingSpaces + normalizedHtml + trailingSpaces;
    };

    const normalizedStr1 = preserveLeadingTrailingSpaces(str1);
    const normalizedStr2 = preserveLeadingTrailingSpaces(str2);

    if (display_log == true) {
        console.log('=== HTML COMPARISON DEBUG ===');
        console.log('String 1:', normalizedStr1);
        console.log('String 2:', normalizedStr2);
        console.log('Are equal:', normalizedStr1 === normalizedStr2);
        
        // Find first difference
        const maxLen = Math.max(normalizedStr1.length, normalizedStr2.length);
        for (let i = 0; i < maxLen; i++) {
            if (normalizedStr1[i] !== normalizedStr2[i]) {
                const contextStart = Math.max(0, i - 20);
                const contextEnd = Math.min(maxLen, i + 20);
                console.log(`\nFirst difference at position ${i}:`);
                console.log(`String 1: "${normalizedStr1.substring(contextStart, contextEnd)}"`);
                console.log(`String 2: "${normalizedStr2.substring(contextStart, contextEnd)}"`);
                console.log(`Char 1: "${normalizedStr1[i] || '(missing)'}" (code: ${normalizedStr1.charCodeAt(i)})`);
                console.log(`Char 2: "${normalizedStr2[i] || '(missing)'}" (code: ${normalizedStr2.charCodeAt(i)})`);
                break;
            }
        }
    }

    return normalizedStr1 === normalizedStr2;
}

function wtaiFormatDateToYYYYMMDD(date) {
    if (!date) return ''; // Return an empty string if the date is null or undefined

    var year = date.getFullYear();
    var month = (date.getMonth() + 1).toString().padStart(2, '0'); // Months are 0-indexed
    var day = date.getDate().toString().padStart(2, '0');

    return `${year}-${month}-${day}`;
}

function wpautop(str) {
    // Convert double line breaks to paragraph breaks
    str = str.trim().replace(/(\r\n|\n|\r){2,}/g, '</p><p>');

    // Wrap the entire content in a paragraph tag
    str = `<p>${str}</p>`;

    // Replace single line breaks with <br> tags
    str = str.replace(/(\r\n|\n|\r)/g, '<br>');

    // Remove extra <p> tags created by wrapping changes 
    str = str.replace(/<p><\/p>/g, '');

    return str;
}

// Add this function to handle all types of ellipsis
function wtaiHasAnyEllipsis(text) {
    if (!text) return false;
    
    // Array of all possible ellipsis patterns
    const ellipsisPatterns = [
        /\.{3,}/,           // Three or more dots
        /&hellip;/,         // HTML entity
        /\u2026/,           // Unicode ellipsis character (…)
        /\u22EF/,           // Unicode horizontal ellipsis (⋮)
        /\uFE19/,           // Unicode presentation form for vertical ellipsis (︙)
        /\u205D/,           // Tricolon (⁝)
        /\u205E/,           // Vertical four dots (⁞)
        /\u2E2E/,           // Dot leader (⸮)
        /\u2E3C/,           // Stenographic full stop (⸼)
        /\u2E3D/            // Vertical six dots (⸽)
    ];
    
    return ellipsisPatterns.some(pattern => pattern.test(text));
}

function wtaiNormalizeHTML(html) {
    // Remove TinyMCE specific attributes
    html = html.replace(/\s*data-mce-[^=]*="[^"]*"/gi, '')
              .replace(/\s*contenteditable="[^"]*"/gi, '')
              .replace(/\s*data-mce-[^=]*='[^']*'/gi, '');
              
    const parser = new DOMParser();
    const doc = parser.parseFromString(html, 'text/html');
    
    // Helper function to sort attributes
    function sortAttributes(el) {
        // Process style attribute if it exists
        const styleAttr = el.getAttribute('style');
        if (styleAttr) {
            el.setAttribute('style', sortStyle(styleAttr));
        }
        
        // Get all attributes and sort them
        const attributes = Array.from(el.attributes);
        
        // Remove all attributes
        attributes.forEach(attr => el.removeAttribute(attr.name));
        
        // Re-add in sorted order
        attributes
            .sort((a, b) => a.name.localeCompare(b.name))
            .forEach(attr => el.setAttribute(attr.name, attr.value));
    }
  
    // Helper function to sort styles
    function sortStyle(style) {
        return style.split(';')
            .map(s => s.trim())
            .filter(s => s)
            .sort()
            .map(s => s.endsWith(';') ? s : s + ';')
            .join(' ');
    }
    
    // Normalize non-breaking spaces
    function replaceNonBreakingSpaces(node) {
        if (node.nodeType === Node.TEXT_NODE) {
            node.textContent = node.textContent.replace(/\u00A0/g, ' ').trim();
        }
    }
  
    // Traverse and normalize elements
    function traverse(element) {
        Array.from(element.children).forEach(child => {
            if (child.tagName.toLowerCase() === 'br') {
                child.outerHTML = '<br />'; // Normalize <br> tags
            }
            sortAttributes(child);
            traverse(child);
        });
    }
    
    // Normalize the nodes
    function normalizeNodes(element) {
        element.childNodes.forEach(node => {
            replaceNonBreakingSpaces(node);
        });
    }

    traverse(doc.body);
    normalizeNodes(doc.body);
    return doc.body.innerHTML.trim();
}

function wtaiGetRecordIDFromKOID(koId) {
    if (!koId) {
        return '';
    }
    
    // Convert to string to handle both string and number inputs
    var koIdStr = String(koId);
    
    // If the string doesn't contain underscores, assume it's already a record ID
    if (!koIdStr.includes('_')) {
        return parseInt(koIdStr);
    }

    // Split by underscore and get the last part (recordId)
    var parts = koIdStr.split('_');
    
    // Need at least 4 parts: type, storeId, language, recordId
    if (parts.length < 4) {
        return parseInt(koIdStr);
    }

    var recordId = parts[parts.length - 1];
    recordId = parseInt(recordId);

    return recordId;
}

function wtaiIsNumeric(value) {
    return value != null && value !== '' && !isNaN(parseFloat(value)) && isFinite(value);
}
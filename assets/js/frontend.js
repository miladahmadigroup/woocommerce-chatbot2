jQuery(document).ready(function($) {
    'use strict';
    
    let chatSession = null;
    let isWindowOpen = false;
    let isFullscreen = false;
    let isProcessingMessage = false;
    let notificationSound = null;
    let isPageVisible = true;
    let unreadMessages = 0;
    
    // Initialize chatbot
    initChatbot();
    
    function initChatbot() {
        createNotificationSound();
        setupPageVisibilityListener();
        bindEventHandlers();
        initializeAccessibility();
        
        // Add shake animation on page load
        setTimeout(function() {
            $('#wc-chatbot-icon').addClass('shake');
            setTimeout(function() {
                $('#wc-chatbot-icon').removeClass('shake');
            }, 800);
        }, 2000);
    }
    
    function bindEventHandlers() {
        // Chat icon click event
        $(document).on('click', '#wc-chatbot-icon', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            if (!isWindowOpen) {
                openChatWindow();
            } else {
                closeChatWindow();
            }
        });
        
        // Minimize button click event
        $(document).on('click', '#wc-chatbot-minimize', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            if (isFullscreen) {
                exitFullscreen();
            } else {
                closeChatWindow();
            }
        });
        
        // Fullscreen button click event
        $(document).on('click', '#wc-chatbot-fullscreen', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            if (isFullscreen) {
                exitFullscreen();
            } else {
                enterFullscreen();
            }
        });
        
        // Form submit event - اصلاح شده
        $(document).on('submit', '#wc-chatbot-form', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Form submitted'); // Debug log
            
            if (!isProcessingMessage) {
                sendMessage();
            }
            return false;
        });
        
        // Send button click event - اضافه شده
        $(document).on('click', '#wc-chatbot-send', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Send button clicked'); // Debug log
            
            if (!isProcessingMessage) {
                sendMessage();
            }
            return false;
        });
        
        // Enter key event
        $(document).on('keypress', '#wc-chatbot-message-input', function(e) {
            if (e.which === 13 && !e.shiftKey) {
                e.preventDefault();
                if (!isProcessingMessage) {
                    sendMessage();
                }
            }
        });
        
        // ESC key to exit fullscreen
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && isFullscreen) {
                exitFullscreen();
            }
        });
        
        // Prevent form from closing chat
        $(document).on('click', '#wc-chatbot-window', function(e) {
            e.stopPropagation();
        });
        
        // Close chat when clicking outside
        $(document).on('click', function(e) {
            if (isWindowOpen && !$(e.target).closest('#wc-chatbot-widget').length) {
                // Don't close - just ignore
                // closeChatWindow();
            }
        });
    }
    
    function createNotificationSound() {
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            
            notificationSound = function() {
                const oscillator = audioContext.createOscillator();
                const gainNode = audioContext.createGain();
                
                oscillator.connect(gainNode);
                gainNode.connect(audioContext.destination);
                
                oscillator.frequency.value = 800;
                oscillator.type = 'sine';
                
                gainNode.gain.setValueAtTime(0, audioContext.currentTime);
                gainNode.gain.linearRampToValueAtTime(0.1, audioContext.currentTime + 0.01);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
                
                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + 0.3);
            };
        } catch (e) {
            notificationSound = function() {};
        }
    }
    
    function setupPageVisibilityListener() {
        let hidden, visibilityChange;
        
        if (typeof document.hidden !== "undefined") {
            hidden = "hidden";
            visibilityChange = "visibilitychange";
        } else if (typeof document.msHidden !== "undefined") {
            hidden = "msHidden";
            visibilityChange = "msvisibilitychange";
        } else if (typeof document.webkitHidden !== "undefined") {
            hidden = "webkitHidden";
            visibilityChange = "webkitvisibilitychange";
        }
        
        function handleVisibilityChange() {
            isPageVisible = !document[hidden];
            if (isPageVisible) {
                unreadMessages = 0;
                updateNotificationBadge();
                resetPageTitle();
            }
        }
        
        if (typeof document.addEventListener !== "undefined") {
            document.addEventListener(visibilityChange, handleVisibilityChange, false);
        }
    }
    
    function openChatWindow() {
        console.log('Opening chat window'); // Debug log
        
        if (!chatSession) {
            startNewSession();
        }
        
        $('#wc-chatbot-window').show();
        isWindowOpen = true;
        
        // Focus on input with delay
        setTimeout(function() {
            $('#wc-chatbot-message-input').focus();
        }, 100);
        
        unreadMessages = 0;
        updateNotificationBadge();
        resetPageTitle();
        
        scrollToBottom();
    }
    
    function closeChatWindow() {
        console.log('Closing chat window'); // Debug log
        
        $('#wc-chatbot-window').hide();
        isWindowOpen = false;
        
        if (isFullscreen) {
            exitFullscreen();
        }
    }
    
    function enterFullscreen() {
        $('#wc-chatbot-widget').addClass('fullscreen');
        $('#wc-chatbot-fullscreen').html(`
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                <path d="M8 3V5H5V8H3V3H8ZM3 16V21H8V19H5V16H3ZM16 19H21V16H19V19H16V21H21V16H19V19ZM21 8V3H16V5H19V8H21Z" fill="currentColor"/>
            </svg>
        `);
        isFullscreen = true;
        $('body').css('overflow', 'hidden');
    }
    
    function exitFullscreen() {
        $('#wc-chatbot-widget').removeClass('fullscreen');
        $('#wc-chatbot-fullscreen').html(`
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                <path d="M7 14H5V19H10V17H7V14ZM5 10H7V7H10V5H5V10ZM17 7H14V5H19V10H17V7ZM14 17H17V14H19V19H14V17Z" fill="currentColor"/>
            </svg>
        `);
        isFullscreen = false;
        $('body').css('overflow', '');
    }
    
    function startNewSession() {
        console.log('Starting new session'); // Debug log
        
        $.ajax({
            url: wc_chatbot_vars.ajax_url,
            type: 'POST',
            data: {
                action: 'wc_chatbot_start_session',
                nonce: wc_chatbot_vars.nonce
            },
            success: function(response) {
                console.log('Session response:', response); // Debug log
                if (response.success) {
                    chatSession = response.data.session_id;
                    console.log('Session started:', chatSession); // Debug log
                } else {
                    console.error('Failed to start chat session:', response.data);
                    showErrorMessage('خطا در شروع جلسه چت');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error starting session:', status, error);
                showErrorMessage('خطا در برقراری ارتباط');
            }
        });
    }
    
    function sendMessage() {
        console.log('sendMessage called'); // Debug log
        
        const messageInput = $('#wc-chatbot-message-input');
        const message = messageInput.val().trim();
        
        console.log('Message to send:', message); // Debug log
        console.log('Chat session:', chatSession); // Debug log
        console.log('Is processing:', isProcessingMessage); // Debug log
        
        if (!message) {
            console.log('Empty message, returning'); // Debug log
            return;
        }
        
        if (isProcessingMessage) {
            console.log('Already processing, returning'); // Debug log
            return;
        }
        
        if (!chatSession) {
            console.log('No chat session, starting new one'); // Debug log
            showErrorMessage('جلسه چت شروع نشده است. لطفا صفحه را رفرش کنید.');
            startNewSession();
            return;
        }
        
        // Set processing state
        isProcessingMessage = true;
        setUIProcessingState(true);
        
        console.log('Processing message...'); // Debug log
        
        // Clear input immediately
        messageInput.val('');
        
        // Add user message to chat
        addMessage(message, 'user');
        
        // Show typing indicator
        showTypingIndicator();
        
        // Send to server
        console.log('Sending AJAX request'); // Debug log
        
        $.ajax({
            url: wc_chatbot_vars.ajax_url,
            type: 'POST',
            data: {
                action: 'wc_chatbot_send_message',
                message: message,
                session_id: chatSession,
                nonce: wc_chatbot_vars.nonce
            },
            timeout: 30000, // 30 second timeout
            success: function(response) {
                console.log('AJAX success:', response); // Debug log
                hideTypingIndicator();
                
                if (response.success) {
                    const botResponse = response.data.response;
                    const cleanResponse = cleanAIResponse(botResponse);
                    addMessage(cleanResponse, 'bot', true);
                    playNotificationSound();
                } else {
                    console.error('Server error:', response.data);
                    showErrorMessage(response.data || wc_chatbot_vars.error_message);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', status, error, xhr.responseText); // Debug log
                hideTypingIndicator();
                
                let errorMessage = wc_chatbot_vars.error_message;
                if (status === 'timeout') {
                    errorMessage = 'زمان انتظار تمام شد. لطفا دوباره تلاش کنید.';
                } else if (xhr.status === 429) {
                    errorMessage = 'تعداد درخواست‌ها بیش از حد است. کمی صبر کنید.';
                } else if (xhr.status === 0) {
                    errorMessage = 'مشکل در اتصال به اینترنت. لطفا اتصال خود را بررسی کنید.';
                }
                
                showErrorMessage(errorMessage);
            },
            complete: function() {
                console.log('AJAX complete'); // Debug log
                setUIProcessingState(false);
                isProcessingMessage = false;
                
                // Focus back on input
                setTimeout(function() {
                    $('#wc-chatbot-message-input').focus();
                }, 100);
            }
        });
    }
    
    function cleanAIResponse(response) {
        if (!response) return response;
        
        // Remove HTML artifacts
        response = response.replace(/\s*(target|rel|class|title|style)=["'][^"']*["']/gi, '');
        response = response.replace(/(\]\([^)]*)"[^"]*>([^<]*)<\/a>/, '$1)');
        
        // Clean malformed links
        response = response.replace(/\[([^\]]*)\]\([^)]*["'<>][^)]*\)/, '$1');
        
        // Fix Persian text
        response = response.replace(/ي/g, 'ی').replace(/ك/g, 'ک');
        
        // Clean excessive whitespace
        response = response.replace(/\n{3,}/g, '\n\n').trim();
        
        return response;
    }
    
    function setUIProcessingState(processing) {
        const input = $('#wc-chatbot-message-input');
        const button = $('#wc-chatbot-send, #wc-chatbot-form button[type="submit"]');
        
        if (processing) {
            input.prop('disabled', true);
            button.prop('disabled', true);
            $('#wc-chatbot-widget').addClass('chatbot-loading');
        } else {
            input.prop('disabled', false);
            button.prop('disabled', false);
            $('#wc-chatbot-widget').removeClass('chatbot-loading');
        }
    }
    
    function addMessage(content, type, isNewMessage = false) {
        const messagesContainer = $('#wc-chatbot-messages');
        const currentTime = new Date().toLocaleTimeString('fa-IR', {
            hour: '2-digit',
            minute: '2-digit'
        });
        
        const formattedContent = formatMessageContent(content, type);
        
        const messageClass = isNewMessage ? 'message new-message' : 'message';
        const messageHtml = `
            <div class="${messageClass} ${type}-message" data-timestamp="${Date.now()}">
                <div class="message-content">${formattedContent}</div>
                <div class="message-time">${currentTime}</div>
            </div>
        `;
        
        messagesContainer.append(messageHtml);
        
        if (type === 'bot' && !isWindowOpen) {
            unreadMessages++;
            updateNotificationBadge();
            updatePageTitle();
        }
        
        scrollToBottom();
        
        // Cleanup old messages for performance
        const messages = messagesContainer.find('.message');
        if (messages.length > 50) {
            messages.slice(0, messages.length - 50).remove();
        }
    }
    
    function formatMessageContent(content, type) {
        let formatted = escapeHtml(content);
        
        // Convert **bold** to <strong>
        formatted = formatted.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        
        // Convert *italic* to <em>
        formatted = formatted.replace(/\*(.*?)\*/g, '<em>$1</em>');
        
        // Convert line breaks
        formatted = formatted.replace(/\n\n+/g, '</p><p>');
        formatted = formatted.replace(/\n/g, '<br>');
        
        if (!formatted.includes('<p>')) {
            formatted = '<p>' + formatted + '</p>';
        }
        
        // Convert bullet points
        formatted = formatted.replace(/^[\-\*\•]\s+(.+)$/gm, '<li>$1</li>');
        if (formatted.includes('<li>')) {
            formatted = formatted.replace(/(<li>.*?<\/li>)/gs, '<ul>$1</ul>');
        }
        
        // Enhanced URL handling
        const urlRegex = /(https?:\/\/[^\s<>"]+)/g;
        formatted = formatted.replace(urlRegex, function(url) {
            const cleanUrl = url.replace(/['">\s].*$/, '');
            
            try {
                const urlObj = new URL(cleanUrl);
                let displayText = urlObj.hostname;
                
                if (urlObj.pathname && urlObj.pathname !== '/') {
                    const pathParts = urlObj.pathname.split('/').filter(part => part);
                    if (pathParts.length > 0) {
                        const lastPart = pathParts[pathParts.length - 1];
                        if (lastPart.length > 0) {
                            displayText += '/' + decodeURIComponent(lastPart);
                        }
                    }
                }
                
                if (displayText.length > 40) {
                    displayText = displayText.substring(0, 40) + '...';
                }
                
                return `<a href="${cleanUrl}" target="_blank" rel="noopener noreferrer" class="chat-link">${displayText}</a>`;
            } catch (e) {
                const displayUrl = cleanUrl.length > 40 ? cleanUrl.substring(0, 40) + '...' : cleanUrl;
                return `<a href="${cleanUrl}" target="_blank" rel="noopener noreferrer" class="chat-link">${displayUrl}</a>`;
            }
        });
        
        return formatted;
    }
    
    function playNotificationSound() {
        if (!isPageVisible || !isWindowOpen) {
            if (notificationSound) {
                try {
                    notificationSound();
                } catch (e) {
                    console.log('Could not play notification sound:', e);
                }
            }
        }
    }
    
    function updateNotificationBadge() {
        const badge = $('.notification-badge');
        if (unreadMessages > 0 && !isWindowOpen) {
            if (badge.length === 0) {
                $('#wc-chatbot-icon').append(`<div class="notification-badge">${unreadMessages}</div>`);
            } else {
                badge.text(unreadMessages).show();
            }
        } else {
            badge.hide();
        }
    }
    
    function updatePageTitle() {
        if (unreadMessages > 0 && !isPageVisible) {
            const originalTitle = document.title.replace(/^\(\d+\) پیام جدید - /, '');
            document.title = `(${unreadMessages}) پیام جدید - ${originalTitle}`;
        }
    }
    
    function resetPageTitle() {
        document.title = document.title.replace(/^\(\d+\) پیام جدید - /, '');
    }
    
    function showTypingIndicator() {
        $('#wc-chatbot-typing').show();
        scrollToBottom();
    }
    
    function hideTypingIndicator() {
        $('#wc-chatbot-typing').hide();
    }
    
    function showErrorMessage(message) {
        addMessage(`خطا: ${message}`, 'bot');
    }
    
    function scrollToBottom() {
        const messagesContainer = $('#wc-chatbot-messages');
        if (messagesContainer.length) {
            messagesContainer.scrollTop(messagesContainer[0].scrollHeight);
        }
    }
    
    function initializeAccessibility() {
        $('#wc-chatbot-icon').attr('aria-label', 'باز کردن چت بات');
        $('#wc-chatbot-minimize').attr('aria-label', 'بستن چت');
        $('#wc-chatbot-fullscreen').attr('aria-label', 'حالت تمام صفحه');
        $('#wc-chatbot-message-input').attr('aria-label', 'پیام خود را بنویسید');
        
        $('#wc-chatbot-icon').attr('tabindex', '0').on('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $(this).click();
            }
        });
    }
    
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { 
            return map[m]; 
        });
    }
    
    // Handle window resize
    $(window).on('resize', function() {
        if (isWindowOpen && $(window).width() < 480) {
            const chatWindow = $('#wc-chatbot-window');
            chatWindow.css({
                'width': '95vw',
                'height': '80vh'
            });
        }
    });
    
    // Enhanced error handling
    window.addEventListener('error', function(e) {
        console.error('Chatbot JS Error:', e.error);
        
        if (isProcessingMessage) {
            setUIProcessingState(false);
            isProcessingMessage = false;
            hideTypingIndicator();
        }
    });
    
    // Debug information
    if (typeof console !== 'undefined' && console.log) {
        console.log('WC Chatbot Frontend loaded');
        console.log('AJAX URL:', wc_chatbot_vars.ajax_url);
        console.log('Nonce:', wc_chatbot_vars.nonce);
    }
});
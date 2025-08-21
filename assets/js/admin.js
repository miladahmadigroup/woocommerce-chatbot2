jQuery(document).ready(function($) {
    'use strict';
    
    // Knowledge Base Management
    let editingItemId = null;
    
    // Add new knowledge item button
    $('#add-knowledge-btn').on('click', function() {
        resetForm();
        $('#form-title').text('افزودن مورد جدید');
        $('#knowledge-form').slideDown();
        $('#item-name').focus();
    });
    
    // Cancel button
    $('#cancel-btn').on('click', function() {
        $('#knowledge-form').slideUp();
        resetForm();
    });
    
    // Edit buttons
    $(document).on('click', '.edit-btn', function() {
        const itemId = $(this).data('id');
        editKnowledgeItem(itemId);
    });
    
    // Delete buttons
    $(document).on('click', '.delete-btn', function() {
        const itemId = $(this).data('id');
        if (confirm('آیا از حذف این مورد اطمینان دارید؟')) {
            deleteKnowledgeItem(itemId);
        }
    });
    
    // Form submission
    $('#knowledge-item-form').on('submit', function(e) {
        e.preventDefault();
        
        if (!validateForm()) {
            return;
        }
        
        const formData = {
            action: 'wc_chatbot_knowledge_action',
            knowledge_action: editingItemId ? 'edit' : 'add',
            name: $('#item-name').val(),
            description: $('#item-description').val(),
            link: $('#item-link').val(),
            nonce: wc_chatbot_ajax.nonce
        };
        
        if (editingItemId) {
            formData.item_id = editingItemId;
        }
        
        // Show loading state
        const submitBtn = $('#knowledge-item-form button[type="submit"]');
        const originalText = submitBtn.text();
        submitBtn.text('در حال ذخیره...').prop('disabled', true);
        
        $.ajax({
            url: wc_chatbot_ajax.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    showNotice('عملیات با موفقیت انجام شد!', 'success');
                    $('#knowledge-form').slideUp();
                    resetForm();
                    // Reload the page to show updated data
                    location.reload();
                } else {
                    showNotice('خطایی رخ داد. لطفا دوباره تلاش کنید.', 'error');
                }
            },
            error: function() {
                showNotice('خطایی در ارتباط با سرور رخ داد.', 'error');
            },
            complete: function() {
                submitBtn.text(originalText).prop('disabled', false);
            }
        });
    });
    
    // API Test Button
    $('#test-api-btn').on('click', function() {
        const apiKey = $('#api_key').val().trim();
        const resultSpan = $('#api-test-result');
        const testBtn = $(this);
        
        if (!apiKey) {
            showApiTestResult('لطفا ابتدا کلید API را وارد کنید.', 'error');
            return;
        }
        
        // Show loading
        testBtn.prop('disabled', true).text('در حال تست...');
        resultSpan.html('<span class="spinner is-active" style="float: none; margin: 0;"></span>');
        
        $.ajax({
            url: wc_chatbot_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'wc_chatbot_test_api',
                api_key: apiKey,
                nonce: wc_chatbot_ajax.nonce
            },
            timeout: 30000, // 30 second timeout
            success: function(response) {
                if (response.success) {
                    showApiTestResult(response.data.message || 'اتصال موفقیت‌آمیز', 'success');
                } else {
                    showApiTestResult(response.data.message || 'اتصال ناموفق', 'error');
                }
            },
            error: function(xhr, status, error) {
                let errorMessage = 'خطا در ارتباط با سرور';
                
                if (status === 'timeout') {
                    errorMessage = 'زمان اتصال به پایان رسید. سرور ممکن است در دسترس نباشد.';
                } else if (xhr.responseJSON && xhr.responseJSON.data) {
                    errorMessage = xhr.responseJSON.data;
                }
                
                showApiTestResult(errorMessage, 'error');
            },
            complete: function() {
                testBtn.prop('disabled', false).text('تست اتصال');
            }
        });
    });
    
    function showApiTestResult(message, type) {
        const resultSpan = $('#api-test-result');
        const iconClass = type === 'success' ? '✓' : '✗';
        const colorClass = type === 'success' ? 'green' : 'red';
        
        resultSpan.html(`<span style="color: ${colorClass}; font-weight: bold;">${iconClass} ${message}</span>`);
        
        // Auto hide after 10 seconds
        setTimeout(function() {
            resultSpan.fadeOut(500, function() {
                $(this).html('').show();
            });
        }, 10000);
    }
    
    function editKnowledgeItem(itemId) {
        const row = $(`tr[data-id="${itemId}"]`);
        const name = row.find('td:nth-child(2)').text();
        const description = row.find('td:nth-child(4)').text();
        const linkCell = row.find('td:nth-child(5) a');
        const link = linkCell.length ? linkCell.attr('href') : '';
        
        // Fill form with existing data
        $('#item-id').val(itemId);
        $('#item-name').val(name);
        $('#item-description').val(description);
        $('#item-link').val(link);
        
        editingItemId = itemId;
        $('#form-title').text('ویرایش مورد');
        $('#knowledge-form').slideDown();
        $('#item-name').focus();
    }
    
    function deleteKnowledgeItem(itemId) {
        const row = $(`tr[data-id="${itemId}"]`);
        
        // Show loading state
        row.addClass('loading');
        
        $.ajax({
            url: wc_chatbot_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'wc_chatbot_knowledge_action',
                knowledge_action: 'delete',
                item_id: itemId,
                nonce: wc_chatbot_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    row.fadeOut(300, function() {
                        $(this).remove();
                    });
                    showNotice('مورد با موفقیت حذف شد.', 'success');
                } else {
                    showNotice('خطایی در حذف مورد رخ داد.', 'error');
                    row.removeClass('loading');
                }
            },
            error: function() {
                showNotice('خطایی در ارتباط با سرور رخ داد.', 'error');
                row.removeClass('loading');
            }
        });
    }
    
    function resetForm() {
        $('#knowledge-item-form')[0].reset();
        $('#item-id').val('');
        editingItemId = null;
        clearValidationErrors();
    }
    
    function validateForm() {
        clearValidationErrors();
        let isValid = true;
        
        const name = $('#item-name').val().trim();
        if (!name) {
            showFieldError('#item-name', 'نام الزامی است.');
            isValid = false;
        }
        
        const link = $('#item-link').val().trim();
        if (link && !isValidUrl(link)) {
            showFieldError('#item-link', 'لینک وارد شده معتبر نیست.');
            isValid = false;
        }
        
        return isValid;
    }
    
    function showFieldError(fieldSelector, message) {
        const field = $(fieldSelector);
        field.addClass('form-invalid');
        
        // Remove existing error message
        field.siblings('.validation-error').remove();
        
        // Add error message
        field.after(`<span class="validation-error">${message}</span>`);
    }
    
    function clearValidationErrors() {
        $('.form-invalid').removeClass('form-invalid');
        $('.validation-error').remove();
    }
    
    function isValidUrl(string) {
        try {
            new URL(string);
            return true;
        } catch (_) {
            return false;
        }
    }
    
    function showNotice(message, type) {
        const noticeClass = type === 'success' ? 'notice-success' : 'notice-error';
        const notice = $(`
            <div class="notice ${noticeClass} is-dismissible">
                <p>${message}</p>
                <button type="button" class="notice-dismiss">
                    <span class="screen-reader-text">بستن این اعلان</span>
                </button>
            </div>
        `);
        
        // Insert notice at the top of the page
        $('.wrap h1').after(notice);
        
        // Handle dismiss button
        notice.find('.notice-dismiss').on('click', function() {
            notice.fadeOut(300, function() {
                $(this).remove();
            });
        });
        
        // Auto-hide success notices after 5 seconds
        if (type === 'success') {
            setTimeout(function() {
                notice.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        }
    }
    
    // Debug information display (for development)
    if (typeof console !== 'undefined' && console.log) {
        console.log('WC Chatbot Admin JS loaded');
        console.log('AJAX URL:', wc_chatbot_ajax.ajax_url);
    }
    
    // Dashboard stats refresh
    if ($('.stats-container').length) {
        // Auto-refresh stats every 5 minutes
        setInterval(function() {
            location.reload();
        }, 300000); // 5 minutes
    }
    
    // Responsive table handling
    function handleResponsiveTable() {
        if ($(window).width() < 782) {
            $('.wp-list-table').addClass('mobile-table');
        } else {
            $('.wp-list-table').removeClass('mobile-table');
        }
    }
    
    handleResponsiveTable();
    $(window).on('resize', handleResponsiveTable);
});
define(
    [
        'jquery',
        'mage/url',
        'mage/translate',
        'Magento_Ui/js/modal/confirm',
        'intlTelInput',
        'intlTelInputUtils',
        'mage/calendar',
        'mage/cookies',
        'owl-carousel'
    ], function ($, urlBuilder, $t, confirm, intlTelInput, intlTelInputUtils) {
        'use strict';

        var formKey = $.mage.cookies.get('form_key'),
            currencySign,
            currentProductId,
            otpTimerInterval,
            mediaQuery = '(max-width: 360px)',
            numbersResponse = null,
            numberCarousel = $('.numbers-list-container'),
            numberCarouselDotTodisplay = 5,
            urlHashValue = location.hash;

        function getChildProductId(config_product_id, attr_code, attr_value, fetch_numbers = 1) {
            $('.selected-child-product').val(0);
            $('.selected-child-product-name').val('');
            $('.selected-child-product-sku').val('');
            $('.change-number-option').addClass('d-none');
            var postData = [];
            postData.push({
                name: 'form_key',
                value: formKey
            });
            postData.push({
                name: 'config_product_id',
                value: config_product_id
            });
            postData.push({
                name: 'attr_code',
                value: attr_code
            });
            postData.push({
                name: 'attr_value',
                value: attr_value
            });
            postData.push({
                name: 'sim_type',
                value: $('.selected-sim-type').val()
            });
            postData.push({
                name: 'number_price',
                value: $('.number-item-container.selected-number .toggle-number-select').attr('data-price')
            });
            $.ajax({
                url: urlBuilder.build('sim-onboarding/index/getchildproductid'),
                type: 'POST',
                data: postData,
                dataType: 'json',
                showLoader: true,
                success: function (data) {
					$('.special_benefits').hide();
                    if (data.success && typeof data.message == 'object') {
                        $('.selected-child-product').val(data.message.child_product_id);
                        $('.selected-child-product-name').val(data.message.child_product_name);
                        $('.selected-child-product-sku').val(data.message.child_product_sku);
                        $('.device-products-items .product-item').each(function () {
                            var productUrl = $(this).find('.product-item-link').attr('data-href')+'?plan_id='+data.message.child_product_id;
                            $(this).find('.product-item-link').attr("href", productUrl);
                            $(this).find('.action.tocart').attr("onclick", "window.location.href='"+productUrl+"'");
                        });
                        $('.product-upfront-price').val(data.message.upfront_price);
                        $('.plan-monthly-price').text(data.message.product_price);
                        $('.plan-due-monthly').text(data.message.due_monthly);
                        $('.selected-number-price').text(data.message.selected_number_price);
                        $('.plan-upfront-price').text(data.message.product_upfront_price);
                        $('.final-price').text(data.message.product_upfront_price);
                        if (data.message.allow_number_selection == '1') {
                            if ($('.change-number-container').hasClass('d-none')) {
                                $('.change-number-option').removeClass('d-none');
                            }
                        }
                        if (data.message.allow_number_selection == '0') {
                            $('.change-number-container').addClass('d-none');
                        }
                        if (fetch_numbers) {
                            var totalCount = data.message.number_class.length,
                                availableTypes = data.message.number_class,
                                numberTypeOptHtml = '',
                                checkedAttr = '',
                                firstType = '';
                            for (var i = 0; i < totalCount; i++) {
                                checkedAttr = '';
                                if (i == 0) {
                                    checkedAttr = 'checked';
                                    firstType = availableTypes[i];
                                }
                                numberTypeOptHtml += '<label class="radio-button choose-number-type radio-btn"><input type="radio" name="number-type-selection" value="'+availableTypes[i]+'" '+checkedAttr+'><span class="checkmark"></span><div class="col select-label"><span class="action">'+availableTypes[i]+' Numbers</span></div></label>';
                            }
                            $('.number-type-switch').html(numberTypeOptHtml);
                            if (firstType != '') {
                                getNumbers(firstType, data.message.child_product_id);
                            }
                        } else {
                            $('.step-1_1').addClass('d-none');
                            $('.step-1_2').removeClass('d-none');
                            $('.step-1_3').addClass('d-none');
                        }
						if (data.message.special_benefits != '') {
							$('.special_benefits').show();
							$('.text-align-right.special_benefits .plan-info-data').html(data.message.special_benefits);
						}else{
							$('.text-align-right.special_benefits .plan-info-data').html('');
						}
                    } else {
                        $('.selected-child-product').val(0);
                        $('.selected-child-product-name').val('');
                        $('.selected-child-product-sku').val('');
                    }
                },
                error: function (data) {
                    $('.selected-child-product').val(0);
                    $('.selected-child-product-name').val('');
                    $('.selected-child-product-sku').val('');
                }
            });
        }

        function getNumbers(number_type = 'free', productId, number_search = '') {
            $('.number-selected').val(0);
            $('.numbers-list-container').html('');
            var postData = [];
            postData.push({
                name: 'form_key',
                value: formKey
            });
            postData.push({
                name: 'number_type',
                value: number_type
            });
            postData.push({
                name: 'number_search',
                value: number_search
            });
            postData.push({
                name: 'product_id',
                value: productId
            });
            $.ajax({
                url: urlBuilder.build('sim-onboarding/index/getnumbers'),
                type: 'POST',
                data: postData,
                dataType: 'json',
                showLoader: true,
                success: function (data) {
                    $('.free-numbers-list').html('');
                    $('.special-numbers-list').html('');
                    $('.premium-numbers-list').html('');
                    if (data.success && typeof data.message == 'object') {
                        numbersResponse = data;
                        var itemToCombine = 9;
                        if (window.matchMedia(mediaQuery).matches) {
                            itemToCombine = 10;
                            numberCarouselDotTodisplay = 3;
                        }
                        updateNumberCarousel(numbersResponse, itemToCombine, numberCarouselDotTodisplay);
                    }
                },
                error: function (data) {
                    $('.numbers-list-container').html('');
                }
            });
        }

        function updateNumberCarousel(data, itemToCombine, dotTodisplay) {
            if (data) {
                var totalCount = data.message.length,
                    checkedAttr = '',
                    selectedClass = '',
                    numberListHtml = '',
                    firstNumber = '';
                var n = 1, optStrs = '', numberData = '';
                for (var i = 0; i < totalCount; i++) {
                    numberData = data.message[i];
                    checkedAttr = '';
                    selectedClass = '';
                    if (i == 0) {
                        checkedAttr = 'checked';
                        selectedClass = ' selected-number';
                        $('.number-selected').val(1);
                        firstNumber = numberData.msisdn;
                    }
                    if(n%itemToCombine == 1){optStrs +='<div class="item">';}
                    optStrs +='<div class="number-item-container'+selectedClass+'"><label class="number-select radio-btn"><span class="msisdn-number">'+numberData.msisdn+'</span><input type="radio" name="number-selection" class="toggle-number-select" data-price="'+numberData.price+'" value="'+numberData.msisdn+'" '+checkedAttr+'><span class="checkmark"></span></label></div>';
                    if(n%itemToCombine == 0){optStrs +='</div>';}
                    if(n == totalCount && n%itemToCombine != 0){optStrs +='</div>';}
                    n++;
                }
                $('.user-selected-number').text(firstNumber);
                numberCarousel.trigger('destroy.owl.carousel');
                numberCarousel.html(optStrs);
                numberCarousel.owlCarousel({
                    items: 1,
                    loop: false,
                    nav: true,
                    dots: true,
                    margin: 10
                });
                $('.numbers-list-container .owl-dots').addClass('d-none');
                var j = 1;
                $('.numbers-list-container .owl-dot').each(function() {
                    $(this).text(j);
                    j++;
                });
                var curIndex = 0;
                var calcIndex = 0;
                var totalLength = $('.numbers-list-container .owl-dot').length;
                var owlCarouselInterval;
                owlCarouselInterval = setInterval(function() {
                    if (totalLength > 0) {
                        calcIndex = dotTodisplay + curIndex;
                        $('.numbers-list-container .owl-dot').each(function(i, el) {
                            if (calcIndex <= totalLength) {
                                if (i >= curIndex && i < calcIndex) {
                                    $(el).removeClass('d-none');
                                } else {
                                    $(el).addClass('d-none');
                                }
                            } else {
                                if (i >= (totalLength - dotTodisplay) && i <= totalLength) {
                                    $(el).removeClass('d-none');
                                } else {
                                    $(el).addClass('d-none');
                                }
                            }
                        });
                        clearInterval(owlCarouselInterval);
                    }
                }, 100);
                $('.numbers-list-container .owl-dots').removeClass('d-none');
                $('.numbers-list-block').removeClass('d-none');
                $('.step-1_1').addClass('d-none');
                $('.step-1_2').removeClass('d-none');
                $('.step-1_3').addClass('d-none');
                $('.number-item-container.selected-number .toggle-number-select').trigger('click');
            }
        }

        function reserveNumber(mobile_number = '', user_type = 'default') {
            $('.number-selection-confirm').attr('disabled', true);
            var postData = [],
                selected_number = mobile_number,
                sim_type = 'Physical SIM';
            if (mobile_number == '') {
                selected_number = $('.user-selected-number').text();
            }
            if ($('.toggle-sim-type').is(':checked')) {
                sim_type = 'eSIM';
            }
            postData.push({
                name: 'form_key',
                value: formKey
            });
            postData.push({
                name: 'msisdn',
                value: selected_number
            });
            postData.push({
                name: 'user_type',
                value: user_type
            });
            postData.push({
                name: 'product_id',
                value: $('.selected-child-product').val()
            });
            $.ajax({
                url: urlBuilder.build('buy-ana/index/reservenumber'),
                type: 'POST',
                data: postData,
                dataType: 'json',
                showLoader: true,
                success: function (data) {
                    if (data.success && typeof data.message == 'object') {
                        var result = data.message;
                        if (result.status && result.status.toLowerCase() == 'success') {
                            $('.user-profile-id').val(result.customerId);
                            $('.confirmed-number-details').text('Selected '+sim_type+' Number');
                            $('.confirmed-number-data').text(selected_number);
                            if ($('.plan-for-raw-sim').val() == 1) {
                                $('.step-1_1').addClass('d-none');
                                $('.step-1_2').addClass('d-none');
                                $('.step-1_3').removeClass('d-none');
                            } else {
                                $('.additional-sim-numbers').val('');
                                if(result.hasOwnProperty("additional_numbers"))
                                {
                                    $('.additional-sim-numbers').val(result.additional_numbers.toString());
                                }
                                addSelectedPlanToCart();
                            }
                        } else {
                            if (result.errorMessage == '' || typeof result.errorMessage == 'undefined') {
                                result.errorMessage = $t('Something went wrong. Please refresh the page and try again.');
                            }
                            $('.number-confirm-error').html(result.errorMessage).removeClass('d-none');
                        }
                        $('.number-selection-confirm').attr('disabled', false);
                    }
                },
                error: function (data) {
                    $('.number-selection-confirm').attr('disabled', false);
                }
            });
        }

        function addSelectedPlanToCart() {
            $('.number-selection-confirm').attr('disabled', true);
            /* var anaPlanOpts = $('.confirm-predefined-plan.selected')
                    .closest('.product-item-actions')
                    .find('.product-add-form form').serializeArray(),
                postData = [],
                objIndex = '',
                anaPlanFinalPrice = parseFloat($('.confirm-predefined-plan.selected')
                    .closest('.product-item-actions')
                    .find('.product-add-form form .predefined-plan-price').val()) + parseFloat($('.user-selected-number-price').val());

            objIndex = anaPlanOpts.findIndex((obj => obj.name == 'ana_plan_price'));
            anaPlanOpts[objIndex].value = anaPlanFinalPrice;

            $.map(anaPlanOpts, function(n, i){
                postData.push({
                    name: n['name'],
                    value: n['value']
                });
            }); */
            var postData = [];
            postData.push({
                name: 'form_key',
                value: formKey
            });
            postData.push({
                name: 'product_id',
                value: $('.selected-child-product').val()
            });
            postData.push({
                name: 'config_product_id',
                value: $('.config-product-id').val()
            });
            postData.push({
                name: 'number',
                value: $('.user-selected-number').text()
            });
            postData.push({
                name: 'number_type',
                value: 'free'
            });
            postData.push({
                name: 'number_price',
                value: $('.number-item-container.selected-number .toggle-number-select').attr('data-price')
            });
            postData.push({
                name: 'upfront_price',
                value: $('.product-upfront-price').val()
            });
            postData.push({
                name: 'sim_type',
                value: $('.selected-sim-type').val()
            });
            postData.push({
                name: 'onboarding_type',
                value: $('.onboarding-type').val()
            });
            if ($('.is-postpaid-user').val() == 1) {
                postData.push({
                    name: 'outstanding_bill_amount',
                    value: $('.outstanding-bill-amt').val()
                });
            }
            if ($('input[name="step-selection"]:checked').val() == 'switch-to-ooredoo') {
                postData.push({
                    name: 'portin_number',
                    value: $('.switch-to-ooredoo').closest('.radiobutton-container').find('input[name="user_mobile_number"]').val()
                });
            }
            if ($('.plan-for-raw-sim').val() == 1) {
                postData.push({
                    name: 'sim_id',
                    value: $('.sim-id').val()
                });
            }
            if($('input[name="step-selection"]:checked').val() == 'choose-new-number' && $('.additional-sim-numbers').val() != '')
            {
                postData.push({
                    name: 'additional_sim_numbers',
                    value: $('.additional-sim-numbers').val()
                });
            }
            $.ajax({
                url: urlBuilder.build('buy-ana/index/addanaplantocart'),
                type: 'POST',
                data: postData,
                dataType: 'json',
                showLoader: true,
                success: function (data) {
                    if (data.success && typeof data.result == 'object') {
                        var result = data.result;
                        if (result.quote_id && result.quote_id > 0) {
                            var value_input = $("input[name='logged_in_customer']").val();
                            if (value_input == 0) {
                                $(".onboarding-steps-container").hide();
                                $(".login_container").show();
                                $("body").addClass('login-screen');
                                navigateTo('.progress-bar-box');
                            }else if ($("body").hasClass('mobile-app')) {
								 window.location.href = urlBuilder.build('checkout/?mobileApp=true');
							} else {
                                window.location.href = urlBuilder.build('checkout/');
                            }
                            /* $('.ana-step').addClass('d-none');
                            $('.personalinfo-main, .confirmed-number-container').removeClass('d-none'); */
                        } else {
                            if (data.message == '' || typeof data.message == 'undefined') {
                                data.message = $t('Something went wrong. Please refresh the page and try again.');
                            }
                            $('.number-confirm-error').html(data.message).removeClass('d-none');
                        }
                    }
                    $('.number-selection-confirm').removeAttr('disabled');
                    /********GTM script***********/
                    if (typeof dataLayer !== 'undefined') {
                        var productSku = $('.selected-child-product-sku').val(),
                            productName = $('.selected-child-product-name').val(),
                            productBrand = '',
                            categoryName = '',
                            productPrice = $('.product-upfront-price').val();
                        console.log("productSku:"+productSku);
                        console.log("productName:"+productName);
                        console.log("productPrice:"+productPrice);
                        dataLayer.push({ ecommerce: null });  // Clear the previous ecommerce object.
                        dataLayer.push({
                          event: "view_item",
                          ecommerce: {
                              currency: "KWD",
                              value: productPrice,
                            items: [
                            {
                              item_id: productSku,
                              item_name: productName,
                              currency: "KWD",
                              discount: 0,
                              index: 0,
                              item_brand: productBrand,
                              item_category: categoryName,
                              item_list_name: categoryName,
                              price: productPrice,
                              quantity: 1
                            }
                            ]
                          }
                        });
                        dataLayer.push({
                            ecommerce: null
                        }); // Clear the previous ecommerce object.
                        dataLayer.push({
                            event: "add_to_cart",
                            ecommerce: {
                                currency: "KWD",
                                value: productPrice,
                                items: [{
                                    item_id: productSku,
                                    item_name: productName,
                                    currency: "KWD",
                                    discount: 0,
                                    index: 0,
                                    item_brand: productBrand,
                                    item_category: categoryName,
                                    item_list_name: categoryName,
                                    price: productPrice,
                                    quantity: 1
                                }]
                            }
                        });
                    }
                    /********GTM script***********/
                },
                error: function (data) {
                }
            });
        }

        function sendOtp(userMsisdn) {
            clearInterval(otpTimerInterval);
            document.getElementById("otp-timer").innerHTML = "";
            $('.send-otp-to-verify').attr('disabled', true);
            $('.existing-number-otp-wrapper, #user-otp-input-error').addClass('d-none');
            $('.user-otp-input').removeClass('mage-error');
            $('.user-otp-input').val('');
            $('.choose-planinfo-container').find('.usertype-error').addClass('d-none');
            var postData = []
            postData.push({
                name: 'form_key',
                value: formKey
            });
            postData.push({
                name: 'user_msisdn',
                value: userMsisdn
            });
            $.ajax({
                url: urlBuilder.build('sim-onboarding/index/sendotp'),
                type: 'POST',
                data: postData,
                dataType: 'json',
                showLoader: true,
                success: function (data) {
                    if (data.success && typeof data.message == 'object') {
                        var result = data.message;
                        if (result.responseCode == '0') {
                            var mobilenew = $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('input[name="user_mobile_number"]').val().replace(/(\d{3})(.*)(\d{3})/, '$1******$3');
                            $('.user_number').text(mobilenew);
                            $('.onboarding-steps-container').addClass('d-none');
                            $('.login-container').removeClass('d-none');
                            setOTPTimer();
                        } else {
                            var responseMessage = $t('Something went wrong. Please try again.');
                            if (result.responseMessage) {
                                responseMessage = result.responseMessage;
                            }
                            $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').html(responseMessage).removeClass('d-none');
                            $('.onboarding-steps-container').removeClass('d-none');
                            $('.login-container').addClass('d-none');
                        }
                        $('.send-otp-to-verify').attr('disabled', false);
                    }
                },
                error: function (data) {
                    $('.send-otp-to-verify').attr('disabled', false);
                }
            });
        }

        function validateOtp(userMsisdn, userOtp) {
            $('.validate-otp').attr('disabled', true);
            var postData = []
            postData.push({
                name: 'form_key',
                value: formKey
            });
            postData.push({
                name: 'email',
                value: userMsisdn
            });
            postData.push({
                name: 'user_otp',
                value: userOtp
            });
            postData.push({
                name: 'type',
                value: ''
            });
            $.ajax({
                url: urlBuilder.build('otp/index/validate'),
                type: 'POST',
                data: postData,
                dataType: 'json',
                showLoader: true,
                success: function (data) {
                    if (data.success) {
                        $('.choose-planinfo-container').find('.usertype-error').addClass('d-none');
                        $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.send-otp-to-verify').removeClass('d-none');
                        $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('input[name="user_mobile_number"]').removeAttr('disabled');
                        $('.continue-migration-btn, .continue-portin-btn').addClass('d-none');
                        $('.user-type').val('');
                        checkUserType($('input[name="step-selection"]:checked').closest('.radiobutton-container').find('input[name="user_mobile_number"]').val());
                    } else {
                        $('.user-otp-input').val('');
                        $('#user-otp-validate-error').text(data.message);
                        $('#user-otp-validate-error').removeClass('d-none');
                    }
                    $('.validate-otp').attr('disabled', false);
                },
                error: function (data) {
                    $('.validate-otp').attr('disabled', false);
                }
            });
        }

        function checkUserType(userMsisdn) {
            $('.validate-otp').attr('disabled', true);
            var postData = []
            postData.push({
                name: 'form_key',
                value: formKey
            });
            postData.push({
                name: 'user_msisdn',
                value: userMsisdn
            });
            postData.push({
                name: 'line_type',
                value: $('.selected-product-linetype').val()
            });
            $.ajax({
                url: urlBuilder.build('sim-onboarding/index/checkusertype'),
                type: 'POST',
                data: postData,
                dataType: 'json',
                showLoader: true,
                success: function (data) {
                    if (data.success && typeof data.message == 'object') {
                        var result = data.message;
                        if (result.responseCode.toLowerCase() == 'gen000' || result.responseCode.toLowerCase() == 'gen005') {
                            $('.user-profile-id').val(result.customerProfileId);
                            if (result.responseCode.toLowerCase() == 'gen000' && result.responseMessage.toLowerCase() == 'success') {
                                if (result.userType == 'anauser') {
                                    /* ANA User */
                                } else {
                                    /* None-ANA User */
                                    var selectedOpt = $('input[name="step-selection"]:checked').val();
                                    if (result.userType == 'prepaiduser' && result.isMigrationAllowed == 1) {
                                        /* Ooredoo Prepaid User */
                                        if (selectedOpt == 'upgrade-to-postpaid') {
                                            $('.is-postpaid-user').val(0);
                                            $('.onboarding-type').val('pre2post-migration');
                                            $('.outstanding-bill-amt').val(0);
                                            $('.outstanding-balance-wrapper').addClass('d-none');
                                            $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.send-otp-to-verify').addClass('d-none');
                                            $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('input[name="user_mobile_number"]').attr('disabled', 'disabled');
                                            $('.continue-migration-btn').removeClass('d-none');
                                            $('.onboarding-steps-container').removeClass('d-none');
                                            $('.login-container').addClass('d-none');
                                        }
                                        if (selectedOpt == 'upgrade-to-prepaid') {
                                            $('.is-postpaid-user').val(0);
                                            $('.outstanding-bill-amt').val(0);
                                            $('.outstanding-balance-wrapper').addClass('d-none');
                                            $('.onboarding-steps-container').removeClass('d-none');
                                            $('.login-container').addClass('d-none');
                                            $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').html($t('This is Prepaid Number. Please enter Postpaid Number to continue.'));
                                            $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').removeClass('d-none');
                                        }
                                        if (selectedOpt == 'switch-to-ooredoo') {
                                            $('.onboarding-steps-container').removeClass('d-none');
                                            $('.login-container').addClass('d-none');
                                            $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').html($t('This is Ooredoo number. Please enter non-Ooredoo number to continue.'));
                                            $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').removeClass('d-none');
                                        }
                                    } else if (result.userType == 'postpaiduser' && result.isMigrationAllowed == 1) {
                                        /* Ooredoo Postpaid User */
                                        if (selectedOpt == 'upgrade-to-postpaid') {
                                            if ($('.allow-renewal').val() == 1) {
                                                $('.is-postpaid-user').val(1);
                                                $('.onboarding-type').val('post2post-migration');
                                                postpaidMigration(userMsisdn, result.customerId, result.contractId);
                                            } else {
                                                $('.onboarding-steps-container').removeClass('d-none');
                                                $('.login-container').addClass('d-none');
                                                $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').html($t('This is Postpaid Number. Please enter Prepaid Number to continue.'));
                                                $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').removeClass('d-none');
                                            }
                                        }
                                        if (selectedOpt == 'upgrade-to-prepaid') {
                                            $('.is-postpaid-user').val(1);
                                            $('.onboarding-type').val('post2pre-migration');
                                            postpaidMigration(userMsisdn, result.customerId, result.contractId);
                                        }
                                        if (selectedOpt == 'switch-to-ooredoo') {
                                            $('.onboarding-steps-container').removeClass('d-none');
                                            $('.login-container').addClass('d-none');
                                            $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').html($t('This is Ooredoo number. Please enter non-Ooredoo number to continue.'));
                                            $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').removeClass('d-none');
                                        }
                                    }
                                }
                            }
                            if (result.responseCode.toLowerCase() == 'gen005') {
                                /* None Ooredoo User */
                                var selectedOpt = $('input[name="step-selection"]:checked').val();
                                if (selectedOpt == 'upgrade-to-postpaid' || selectedOpt == 'upgrade-to-prepaid') {
                                    $('.onboarding-steps-container').removeClass('d-none');
                                    $('.login-container').addClass('d-none');
                                    $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').html($t('This is non-ooredoo number. Please enter Ooredoo number to continue.'));
                                    $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').removeClass('d-none');
                                }
                                if (selectedOpt == 'switch-to-ooredoo') {
                                    $('.is-postpaid-user').val(0);
                                    if ($('.selected-product-linetype').val().toLowerCase() == 'postpaid') {
                                        $('.onboarding-type').val('postpaid-simonly-portin');
                                    } else if ($('.selected-product-linetype').val().toLowerCase() == 'prepaid') {
                                        $('.onboarding-type').val('prepaid-simonly-portin');
                                    }
                                    $('.outstanding-bill-amt').val(0);
                                    $('.outstanding-balance-wrapper').addClass('d-none');
                                    $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.send-otp-to-verify').addClass('d-none');
                                    $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('input[name="user_mobile_number"]').attr('disabled', 'disabled');
                                    $('.continue-portin-btn').removeClass('d-none');
                                    $('.onboarding-steps-container').removeClass('d-none');
                                    $('.login-container').addClass('d-none');
                                    $('.user-type').val(result.userType);
                                }
                            }
                        } else {
                            $('.onboarding-steps-container').removeClass('d-none');
                            $('.login-container').addClass('d-none');
                            $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').html(result.responseMessage);
                            $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').removeClass('d-none');
                        }
                        $('.validate-otp').attr('disabled', false);
                    }
                },
                error: function (data) {
                    $('.validate-otp').attr('disabled', false);
                }
            });
        }

        function postpaidMigration(msisdn, customerId, contractId) {
            $('.validate-otp').attr('disabled', true);
            var postData = []
            postData.push({
                name: 'form_key',
                value: formKey
            });
            postData.push({
                name: 'msisdn',
                value: msisdn
            });
            postData.push({
                name: 'customer_id',
                value: customerId
            });
            postData.push({
                name: 'contract_id',
                value: contractId
            });
            $.ajax({
                url: urlBuilder.build('buy-ana/index/migratetoana'),
                type: 'POST',
                data: postData,
                dataType: 'json',
                showLoader: true,
                success: function (data) {
                    if (data.success && typeof data.message == 'object') {
                        var result = data.message;
                        if (result.responseCode.toLowerCase() == 'gen000') {
                            if (result.totalUnbilledAmount > 0) {
                                $('.outstanding-bill-amt').val(result.totalUnbilledAmount);
                                $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.outstanding-balance-wrapper .outstanding-balance-note span').html(result.outstandingBalaceMessage);
                                $('.outstanding-balance-wrapper').removeClass('d-none');
                                $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.send-otp-to-verify').addClass('d-none');
                                $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('input[name="user_mobile_number"]').attr('disabled', 'disabled');
                                $('.continue-migration-btn').removeClass('d-none');
                            } else {
                                $('.outstanding-bill-amt').val(0);
                                $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.outstanding-balance-wrapper').addClass('d-none');
                            }
                            $('.onboarding-steps-container').removeClass('d-none');
                            $('.login-container').addClass('d-none');
                        } else {
                            $('.onboarding-steps-container').removeClass('d-none');
                            $('.login-container').addClass('d-none');
                            $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').html(result.responseMessage);
                            $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.usertype-error').removeClass('d-none');
                        }
                        $('.validate-otp').attr('disabled', false);
                    }
                },
                error: function (data) {
                    $('.validate-otp').attr('disabled', false);
                }
            });
        }

        function setOTPTimer() {
            // Set the date we're counting down to
            var currentDate = new Date();
            var countDownDate = new Date(currentDate.getTime() + 60000).getTime();

            // Update the count down every 1 second
            otpTimerInterval = setInterval(function() {

                // Get today's date and time
                var now = new Date().getTime();

                // Find the distance between now and the count down date
                var distance = countDownDate - now;

                // Time calculations for days, hours, minutes and seconds
                var days = Math.floor(distance / (1000 * 60 * 60 * 24));
                var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                var seconds = Math.floor((distance % (1000 * 60)) / 1000);

                // Display the result in the element with id="otp_timer"
                //document.getElementById("otp-timer").innerHTML = minutes + "." + seconds;
                document.getElementById("otp-timer").innerHTML = seconds + $.mage.__(" seconds ")

                // If the count down is finished, write some text
                if (distance < 0) {
                    clearInterval(otpTimerInterval);
                    document.getElementById("otp-timer").innerHTML = $t('EXPIRED');
                }
            }, 1000);
        }

        function navigateTo(scrollToElement) {
            var bodyElem = $('html');

            scrollToElement = scrollToElement || null;

            if (scrollToElement && $(scrollToElement).length) {
                bodyElem.animate({
                    scrollTop: $(scrollToElement).offset().top
                }, 0);
            }
        }

        function displayEsimConfirmPopup() {
            confirm({
                content: $('#simtype-confirmation-modal-content').html(),
                actions: {
                    confirm: function () {
                        if (!$('.toggle-sim-type-dummy').is(':checked')) {
                            $('.toggle-sim-type-dummy').trigger('click');
                        }
                    },
                    always: function (e) {
                        if ($('.toggle-sim-type').is(':checked') && !$('.toggle-sim-type-dummy').is(':checked')) {
                            $('.toggle-sim-type').trigger('click');
                        }
                    }
                }
            });
        }

        function updateSimType() {
            $('.sim-type-selection').removeClass('selected');
            if ($('.toggle-sim-type').is(':checked')) {
                $('.e-sim-opt').addClass('selected');
                $('.selected-sim-type').val($('.toggle-sim-type').attr('data-checked-value'));
            } else {
                $('.physical-sim-opt').addClass('selected');
                $('.selected-sim-type').val($('.toggle-sim-type').attr('data-unchecked-value'));
            }
            var configProdId = currentProductId;
            var attr_code = $('input[name="attribute_code"]').val();
            var attr_value = $('input[name="commitment-selection"]:checked').val();
            getChildProductId(configProdId, attr_code, attr_value, 0);
        }

        function checkSimLocation() {
            var postData = [];
            postData.push({
                name: 'form_key',
                value: formKey
            });
            postData.push({
                name: 'sim_id',
                value: $('.sim-id').val()
            });
            $.ajax({
                url: urlBuilder.build('sim-onboarding/index/checksimlocation'),
                type: 'POST',
                data: postData,
                dataType: 'json',
                showLoader: true,
                success: function (data) {
                    console.log(data);
                    if (data.success && typeof data.message == 'object') {
                        var result = data.message;
                        if (result.ResultCode == 0 && result.IsValidSimSerial) {
                            addSelectedPlanToCart();
                        } else {
                            $('.sim-id-error').html(result.ResponseMessage).removeClass('d-none');
                        }
                    }
                },
                error: function (data) {
                    $('.sim-id-error').html($t('Something went wrong. Please try again.')).removeClass('d-none');
                }
            });
        }

        return function(config) {
            currencySign = config.currencysymbol;
            currentProductId = config.currentProductId;

            $(document).ready(function() {
                $('input[name="step-selection"]:first').trigger('click');
                $('.numbers-list-container').owlCarousel();
                $('.change-number-option').on('click', function () {
                    $(this).addClass('d-none');
                    $('.change-number-container').removeClass('d-none');
                });
                $('input[name="commitment-selection"]').on('change', function () {
                    $('.choose-commitment').removeClass('cow-active');
                    $(this).closest('.choose-commitment').addClass('cow-active');
                    var configProdId = currentProductId;
                    var attr_code = $(this).closest('.commitment-opts-wrapper').next('input[name="attribute_code"]').val();
                    var attr_value = $(this).val();
                    var selectedOpt = $('input[name="step-selection"]:checked').val();
                    if (selectedOpt == 'choose-new-number') {
                        getChildProductId(configProdId, attr_code, attr_value);
                    }
                    if (selectedOpt == 'upgrade-to-postpaid' || selectedOpt == 'upgrade-to-prepaid') {
                        getChildProductId(configProdId, attr_code, attr_value, 0);
                    }
                    if (selectedOpt == 'switch-to-ooredoo') {
                        getChildProductId(configProdId, attr_code, attr_value);
                    }
                });
                $('input[name="step-selection"]').on('click', function () {
                    $('.radiobutton-container').removeClass('selected');
                    $(this).closest('.radiobutton-container').addClass('selected');
                    $('.step-selection-error-message').addClass('d-none');
                    $('.step-selection-confirm').removeClass('grey-bg-color');
                    $('.step-selection-confirm').addClass('red-bg-color');
                    $('.user-mobilenumber-container').addClass('d-none');
                    $(this).closest('.radiobutton-container').find('.user-mobilenumber-container').removeClass('d-none');
                    var selectedOpt = $(this).val();
                    if (selectedOpt == 'choose-new-number') {
                        $('.step-selection-confirm').removeClass('d-none');
                    }
                    if (selectedOpt == 'upgrade-to-postpaid' || selectedOpt == 'upgrade-to-prepaid' || selectedOpt == 'switch-to-ooredoo') {
                        $('.step-selection-confirm').addClass('d-none');
                    }
                });
                $('.step-selection-confirm').on('click', function () {
                    var selectedOpt = $('input[name="step-selection"]:checked').val();
                    if (typeof selectedOpt == 'undefined') {
                        $('.step-selection-error-message').removeClass('d-none');
                    } else {
                        $(this).removeClass('grey-bg-color');
                        $(this).addClass('red-bg-color');
                        $('.step-selection-error-message').addClass('d-none');
                        if (selectedOpt == 'choose-new-number') {
                            if ($('.selected-product-linetype').val().toLowerCase() == 'postpaid') {
                                $('.onboarding-type').val('postpaid-simonly');
                            } else {
                                $('.onboarding-type').val('prepaid-simonly');
                            }
                            if ($('.commitment-opts-wrapper .super-attribute-select:first input[type="radio"]').is(':checked')) {
                                $('.commitment-opts-wrapper .super-attribute-select:first input[type="radio"]').prop('checked', false);
                            }
                            $('.commitment-opts-wrapper .super-attribute-select:first').trigger('click');
                        }
                        if (selectedOpt == 'upgrade-to-postpaid' || selectedOpt == 'upgrade-to-prepaid' || selectedOpt == 'switch-to-ooredoo') {
                            var userNumber = $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('input[name="user_mobile_number"]').val();
                            $('.user-selected-number').text(userNumber);
                            $('.commitment-opts-wrapper .super-attribute-select:first').trigger('click');
                            $('.select-physical-sim-box, .sim-type-switcher').addClass('d-none');
                        }
                    }
                });
                $('.toggle-sim-type').on('click', function () {
                    if ($(this).is(':checked')) {
                        displayEsimConfirmPopup();
                    } else {
                        if ($('.toggle-sim-type-dummy').is(':checked')) {
                            $('.toggle-sim-type-dummy').trigger('click');
                        }
                    }
                });
                $('.toggle-sim-type-dummy').on('click', function () {
                    updateSimType();
                });
                $('.change-number-container').on('click', 'input[name="number-selection"]', function () {
                    $('.number-item-container').removeClass('selected-number');
                    $(this).closest('.number-item-container').addClass('selected-number');
                    $('.user-selected-number').text($(this).val());
                    var configProdId = currentProductId;
                    var attr_code = $('input[name="attribute_code"]').val();
                    var attr_value = $('input[name="commitment-selection"]:checked').val();
                    getChildProductId(configProdId, attr_code, attr_value, 0);
                });
                $('.number-type-switch').on('change', 'input[name="number-type-selection"]', function () {
                    $('#number-search').val('');
                    $('#number-search').removeClass('input-validation-error');
                    $('.number-search-container').find('.number-search-error').addClass('d-none');
                    getNumbers($(this).val(), $('.selected-child-product').val());
                });
                $('.number-search-container').on('click', 'button.search', function () {
                    var numberSearchVal = $('#number-search').val();
                    if (numberSearchVal == '' || ($.isNumeric(numberSearchVal) && numberSearchVal.length >= 3)) {
                        $('#number-search').removeClass('input-validation-error');
                        $('.number-search-container').find('.number-search-error').addClass('d-none');
                        getNumbers($('input[name="number-type-selection"]:checked').val(), $('.selected-child-product').val(), numberSearchVal);
                    } else {
                        $('#number-search').addClass('input-validation-error');
                        $('.number-search-container').find('.number-search-error').removeClass('d-none');
                    }
                });
                $('.number-selection-confirm').on('click', function () {
                    $('.number-confirm-error').addClass('d-none');
                    var selectedOpt = $('input[name="step-selection"]:checked').val();
                    if (selectedOpt == 'choose-new-number') {
                        if ($('.user-selected-number').text() != '') {
                            reserveNumber();
                        } else {
                            var numberConfirmError = $t('Please choose number to continue.');
                            $('.number-confirm-error').html(numberConfirmError).removeClass('d-none');
                        }
                    } else {
                        if (selectedOpt == 'upgrade-to-postpaid' || selectedOpt == 'upgrade-to-prepaid') {
                            addSelectedPlanToCart();
                        }
                        if (selectedOpt == 'switch-to-ooredoo') {
                            reserveNumber('', $('.user-type').val());
                        }
                    }
                });
                $('input[name="user_mobile_number"]').each(function () {
                    $(this).intlTelInput({
                        separateDialCode: true,
                        autoPlaceholder: false,
                        formatOnDisplay: false,
                        preventInvalidNumbers: true,
                        preferredCountries: [],
                        allowDropdown: false,
                        initialCountry: 'kw',
                        onlyCountries: ['kw'],
                        geoIpLookup: function(success, failure) {
                            $.get("https://ipinfo.io", function() {}, "jsonp").always(function(resp) {
                                var countryCode = (resp && resp.country) ? resp.country : '';
                                success(countryCode);
                            });
                        },
                        utilsScript: intlTelInputUtils
                    });
                });
                $('.send-otp-to-verify, .resend-otp').on('click', function() {
                    $('#user-otp-validate-error').addClass('d-none');
                    $('.choose-planinfo-container').find('.usertype-error').addClass('d-none');
                    var existingNumber = $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('input[name="user_mobile_number"]').val();
                    if (existingNumber == '' || !$.isNumeric(existingNumber) || existingNumber.length < 8) {
                        $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('input[name="user_mobile_number"]').addClass('input-validation-error');
                        $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.user-mobile-number-error').removeClass('d-none');
                    } else {
                        $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('input[name="user_mobile_number"]').removeClass('input-validation-error');
                        $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('.user-mobile-number-error').addClass('d-none');
                        existingNumber = $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('input[name="user_mobile_number"]').intlTelInput('getSelectedCountryData').dialCode + existingNumber;
                        sendOtp(existingNumber);
                    }
                });
                $('.change-existing-number').on('click', function() {
                    $('.onboarding-steps-container').removeClass('d-none');
                    $('.login-container').addClass('d-none');
                    $('#user-otp-validate-error').addClass('d-none');
                });
                $('.validate-otp').on('click', function() {
                    $('#user-otp-validate-error').addClass('d-none');
                    if ($('#otp-timer').text().toLowerCase() == 'expired') {
                        $('#user-otp-input-error').addClass('d-none');
                        $('#user-otp-validate-error').text($t('OTP EXPIRED'));
                        $('#user-otp-validate-error').removeClass('d-none');
                    } else {
                        var existingNumber = $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('input[name="user_mobile_number"]').val();
                        var userOtps = $('input[name="userotps[]"]').map(function() {
                            return $(this).val();
                        }).get();
                        userOtps = userOtps.join('');
                        if (existingNumber == '') {
                            $('.onboarding-steps-container').removeClass('d-none');
                            $('.login-container').addClass('d-none');
                        } else if (userOtps == '' || !$.isNumeric(userOtps) || userOtps == 0) {
                            $('.user-otp-input').addClass('input-validation-error');
                            $('#user-otp-input-error').removeClass('d-none');
                        } else {
                            $('.user-otp-input').removeClass('mage-error');
                            $('#user-otp-input-error').addClass('d-none');
                            existingNumber = $('input[name="step-selection"]:checked').closest('.radiobutton-container').find('input[name="user_mobile_number"]').intlTelInput('getSelectedCountryData').dialCode + existingNumber;
                            validateOtp(existingNumber, userOtps);
                        }
                    }
                });
                $('.continue-migration-btn, .continue-portin-btn').on('click', function() {
                    $('.step-selection-confirm').trigger('click');
                });
                var mediaQueryList = window.matchMedia(mediaQuery);
                mediaQueryList.addEventListener('change', event => {
                    if (event.matches) {
                        numberCarouselDotTodisplay = 3;
                        updateNumberCarousel(numbersResponse, 10, 3);
                    } else {
                        numberCarouselDotTodisplay = 5;
                        updateNumberCarousel(numbersResponse, 9, 5);
                    }
                });
                numberCarousel.on('changed.owl.carousel', function(event) {
                    var curIndex = 0;
                    var calcIndex = 0;
                    var totalLength = $('.numbers-list-container .owl-dot').length;
                    curIndex = event.item.index;
                    calcIndex = numberCarouselDotTodisplay + curIndex;
                    $('.numbers-list-container .owl-dot').each(function(i, el) {
                        if (calcIndex <= totalLength) {
                            if (i >= curIndex && i < calcIndex) {
                                $(el).removeClass('d-none');
                            } else {
                                $(el).addClass('d-none');
                            }
                        } else {
                            if (i >= (totalLength - numberCarouselDotTodisplay) && i <= totalLength) {
                                $(el).removeClass('d-none');
                            } else {
                                $(el).addClass('d-none');
                            }
                        }
                    });
                });
                $('.device-products-items').owlCarousel({
                    loop:false,
                    nav:false,
                    margin:25,
                    dots:true,
                    autoplay:true,
                    autoplayHoverPause:true,
                    responsive:{
                        0:{
                            items:2
                        },
                        600:{
                            items:3
                        },
                        1000:{
                            items:4
                        }
                    }
                });
                if (urlHashValue == '#rawsim') {
                    $('.plan-for-raw-sim').val(1);
                    $('.sim-type-switch').addClass('d-none');
                    $('.plan-name-container .edit-icon a').attr('href', $('.referer-url').val());
                }
                if ($('input[name="step-selection"]:first').is(':checked')) {
                    $('input[name="step-selection"]:first').prop('checked', false);
                    $('input[name="step-selection"]:first').trigger('click');
                    $('.sim-onboarding-page-loader').addClass('d-none');
                }
                $('.sim-id-confirm').on('click', function () {
                    $('.sim-id-error').addClass('d-none');
                    var selectedSimId = $('input[name="sim-id"]').val();
                    if (selectedSimId != '') {
                        checkSimLocation();
                    } else {
                        $('.sim-id-error').html($t('Please provide SIM ID to continue.')).removeClass('d-none');
                    }
                });
            });
        }
    }
);

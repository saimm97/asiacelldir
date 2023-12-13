define([
    'jquery',
    'mage/url',
    'mage/translate',
    'mage/mage',
    'owl-carousel',
    'mage/validation'
], function($, urlBuilder) {
    'use strict';

    return function(config, element) {
        /* var offerPrice = parseInt(0);
        var discountPrice = parseInt(0);
        var vatPrice = parseInt(0); */
        console.log("productUrl", config.productUrl);
        $(document).ready(function() {
            hideSimSwapOrderSummary();

            var isRegularLine = false;
            $('#country').addClass('form-control');
            $(".zero-starting-error").addClass('d-none')

            var modal = $('#lock-number-modal');

            $('#lock-number-modal-close-btn').click(function() {
                hideLockNumberModal();
            });
            function showSimSwapOrderSummary()
            {
                $('.simswap-order-summary').removeClass('d-none')
                $('.simswap-order-summary').addClass('d-flex')
            }
            function hideSimSwapOrderSummary()
            {
                $('.simswap-order-summary').addClass('d-none')
                $('.simswap-order-summary').removeClass('d-flex')
            }



            function displayLockNumberModal(msg) {
                modal.addClass('_show');
                $('#lock-number-modal-msg').html($.mage.__(msg));
            }

            function hideLockNumberModal() {
                modal.removeClass('_show');
            }

            var loginmodal = $('#login-popup-modal');
            $('#login-popup-modal-close-btn').click(function() {
                hideLoginPopupModal();
            });
            function displayLoginPopupModal(msg) {
                $('#loginpopup').val(1);
                loginmodal.addClass('_show');
                $('#login-popup-modal-msg').html($.mage.__(msg));
            }
            function hideLoginPopupModal() {
                $('#loginpopup').val(1);
                loginmodal.removeClass('_show');
            }


            $(document).on('click','.ap_button',function(){
                var sku = $(this).data('sku')
                if(sku == 'online-payment-recharge'){
                    var storecode = $('#store-locale').val();
                    var rechargeUrl = '';
                    if(storecode == 'ar_SA'){
                        rechargeUrl = 'https://www.asiacell.com/e-voucher';
                    }else if(storecode == 'ar_KW'){
                        rechargeUrl = 'https://www.asiacell.com/ku/e-voucher';
                    }else{
                        rechargeUrl = 'https://www.asiacell.com/en/e-voucher';
                    }
                    if ($(window).width() > 767) {
                        window.open(rechargeUrl, '_blank');
                    }else{
                        window.location.href = rechargeUrl;
                    }
                }else{
                    var productUrl = config.productUrl + sku + '.html';
                    window.location.href = productUrl;
                }
            });


            var currencyCode = $("#buysim .currency_code").val();

            if($('#mobile_number').val() != ''){
                $('#mobile_number').prop('disabled', true);
            }else{
                $('#mobile_number').prop('disabled', false);
            }
            $(document).on('click','.spcat_title',function (){
                var choosnumbercount = $('.choosnumbercount.cat_pro_details');
                var tabId = $(this).find("a:first").attr("id");
                var categoryId = config.simSwapCatId;
                var condition = 'tab' + categoryId;
                if(tabId == condition)
                {
                    showSimSwapOrderSummary();
                    choosnumbercount.removeClass('col-xl-10').addClass('col-xl-8');
                }
                else {
                    hideSimSwapOrderSummary()
                    choosnumbercount.removeClass('col-xl-8').addClass('col-xl-10');
                }
            });

            $(document).on('input','#mobile_number',function(){
                $(".zero-starting-error").addClass('d-none')
                let inputValue = $(this).val();
                if (inputValue.startsWith('0')) {
                    $(".zero-starting-error").removeClass('d-none')
                    inputValue = inputValue.substring(1);
                    $(this).val(inputValue);
                }


            });
            $(document).on('input','.toptabcount.sim-device a',function(){
                $('.toptabcount.sim-device a').removeClass('active-a');
                $(this).addClass('active-a');
                var curId = $(this).attr('data-id');
                $('.asiamalltabing').removeClass('tab-active');
                $("#"+curId).addClass("tab-active");
            });

            $(document).on('click','.spcat_title a',function(){
                $('.spcat_title a').removeClass('active-a');
                $(this).addClass('active-a');
                var curId = $(this).attr('id');
                $('.spcat_content').removeClass('tab-active');
                $(".spcat_content[data-id='"+curId+"']").addClass("tab-active");
                $(".spcat_content[data-id='"+curId+"'].tab-active .cat_pro_details").show();
                $(".spcat_content[data-id='"+curId+"'].tab-active .number_order_details").hide();
                var simtype ='';
                var str = $(this).text().toLowerCase();
                if(str.indexOf("prepaid") !== -1){
                    simtype = 'Prepaid sim';
                }
                if(str.indexOf("postpaid") !== -1){
                    simtype = 'Elite sim';
                }
                if(str.indexOf("swap") !== -1){
                    simtype = 'Swap sim';
                }
                if(str.indexOf("yooz") !== -1){
                    simtype = 'Yooz sim';
                }
                $(".user-sim-type").val(simtype);
                //$(".user-sim-classid").val(classid);
                //$(this).find("#reservation_opt").attr('checked', true).trigger('click');
                //$(this).find('.sp_order_summary .product-reservation-price').show();
                //$(this).find('.sp_order_summary .product-main-price').show();
            });
            $(document).on('click','.number_options_buttons button',function(){
                isRegularLine = false;
                $('.number_options_buttons button.active').removeClass('active');
                $(this).addClass('active');
                var btntext = $(this).text();
                var names_arr = ['6','8','13600'];
                var text = $(this).data('value').toString();
                if ($.inArray(text, names_arr) >= 0) {
                    $('.radio_options .reserve_radio').hide();
                    $(this).closest('.spcat_content.tab-active').find('.number_purchase_options').find('.poption #buy_opt').find('.purchase_option_val').prop("checked",1);
                    $(".spcat_content.tab-active #buy_opt").attr('checked', true).trigger('click');
                } else {
                    $('.radio_options .reserve_radio').show();
                }
                /*if (btntext.toLowerCase().indexOf('regular') != -1) {
                    $('.radio_options .reserve_radio').hide();
                    $(this).closest('.spcat_content.tab-active').find('.number_purchase_options').find('.poption #buy_opt').find('.purchase_option_val').prop("checked",1);
                    $(".spcat_content.tab-active #buy_opt").attr('checked', true).trigger('click');
                }else{
                    $('.radio_options .reserve_radio').show();
                    //$(".spcat_content.tab-active #reservation_opt").attr('checked', true).trigger('click');
                }*/
                var pid = $(this).closest('.spcat_content.tab-active').find('.spproduct_id').val();
                var ele = $(this);
                var search_val = $(this).closest('.spcat_content.tab-active').find('.number-search-container').find('#number-search').val();
                console.log('search_val',search_val);
                search_val = (search_val) ? search_val : "null";
                var classid = $(this).attr("data-value");
                var classname = $(this).attr("data-class-name");
                $(".user-sim-classid").val(classid);
                $(".user-sim-classname").val(classname);
                var classid = $(this).closest('.spcat_content.tab-active').find('.user-sim-classid').val();
                var classname = $(this).closest('.spcat_content.tab-active').find('.user-sim-classname').val();
                getNumbers(ele,'free',pid,search_val,classid,classname);
                $('.spcat_content.tab-active').find('.select_number_container').removeClass('col-xl-12');
                $('.spcat_content.tab-active').find('.select_number_container').addClass('col-xl-7');
                $('.spcat_content.tab-active').find('.sp_order_summary').addClass('col-xl-5');
                //$('.spcat_content.tab-active').find('.sp_order_summary').show();
            });
            $(document).on('click','.spselect_number',function(){
                console.log("productUrl", config.productUrl);
                $(this).closest('.spcat_content.tab-active').find('.cat_pro_details').hide();
                $(this).closest('.spcat_content.tab-active').find('.spcat_desc').hide();
                $(this).closest('.spcat_content.tab-active').find('.number_order_details').show();
                var pid = $(this).closest('.spcat_content.tab-active').find('.spproduct_id').val();
                var ele = $(this),
                search_val = "";
                var rtl = (config.storeLocale =='en_US') ? false : true;
                var classid = $(this).closest('.spcat_content.tab-active').find('.user-sim-classid').val();
                var classname = $(this).closest('.spcat_content.tab-active').find('.user-sim-classname').val();
                //getNumbers(ele,'free',pid,search_val,classid);
                $('.spcat_content.tab-active').find('.select_number_container').removeClass('col-xl-12');
                $('.spcat_content.tab-active').find('.select_number_container').addClass('col-xl-7');
                $('.spcat_content.tab-active').find('.sp_order_summary').addClass('col-xl-5');
                //$('.spcat_content.tab-active').find('.sp_order_summary').show();
                $('.number_options_buttons').owlCarousel({
                    items: 4,
                    loop: false,
                    nav: true,
                    dots: false,
                    rtl:rtl,
                    margin: 10
                });
            });

            $(document).on('click','.sp_continue',function(){
                var text;
                var btntext = $(this).closest('.spcat_content.tab-active').find(".number_options_buttons .create_own_no.active").text();
                var names_arr = ['6','8','13600'];
                var textData = $(this).closest('.spcat_content.tab-active').find(".number_options_buttons .create_own_no.active").attr("data-value");
                if (textData) {
                    text = textData.toString();
                }
                if ($.inArray(text, names_arr) >= 0) {
                    $('.radio_options .reserve_radio').hide();
                    //$(this).closest('.spcat_content.tab-active').find('.number_purchase_options').find('.poption #buy_opt').find('.purchase_option_val').prop("checked",1);
                    //$(".spcat_content.tab-active #buy_opt").attr('checked', true).trigger('click');
                    isRegularLine = true;
                } else {
                    $('.radio_options .reserve_radio').show();
                    isRegularLine = false;
                }
                if (isRegularLine) {
                    $(".spcat_content.tab-active #buy_opt").attr('checked', true).trigger('click');
                } else {
                    $(".spcat_content.tab-active #reservation_opt").attr('checked', true).trigger('click');
                }
                /* if (btntext.toLowerCase().indexOf('regular') != -1) {
                    $('.radio_options .reserve_radio').hide();
                    $(this).closest('.spcat_content.tab-active').find('.number_purchase_options').find('.poption #buy_opt').find('.purchase_option_val').prop("checked",1);
                    $(".spcat_content.tab-active #buy_opt").attr('checked', true).trigger('click');
                    $('.spcat_content.tab-active').find('.payment_method').hide();
                }else{
                    $('.radio_options .reserve_radio').show();
                    $(this).closest('.spcat_content.tab-active').find('.number_purchase_options').find('.poption:first').find('.purchase_option_val').prop("checked",1);
                    $(".spcat_content.tab-active #reservation_opt").attr('checked', true).trigger('click');
                } */
                $(this).closest('.spcat_content.tab-active').find('.number_purchase_options').show();
                $('.spcat_content.tab-active .poption buy_radio').addClass('selected_purchase_option');
                $(this).hide();
                $(this).closest('.spcat_content.tab-active').find('.back_proceed_buttons').find('.sp_proceed').show();
            });

            $(document).on('click','.sp_proceed',function(){
                var contactNum = $(this).closest('.spcat_content.tab-active').find('#mobile_number').val();
                var selectedOpt = $(this).closest('.spcat_content.tab-active').find(".number_purchase_options input[name='purchase_option_val']:checked").val();
                var pid = $(this).closest('.spcat_content.tab-active').find('.spproduct_id').val();
                var selNumber = $(this).closest('.spcat_content.tab-active').find('.create_own_number_container').find('.number-item-container.selected-number .msisdn-number').text();
                var selNumberPrice = $(this).closest('.spcat_content.tab-active').find('.user-prepaid-option-price').val();
                var selNumberFullPrice = $(this).closest('.spcat_content.tab-active').find('.user-prepaid-option-full-price').val();
                var selNumberSecreatePrice = $(this).closest('.spcat_content.tab-active').find('.user-prepaid-option-secreate-price').val();
                var simPurchaseOpt = $(this).closest('.spcat_content.tab-active').find('.user-prepaid-option').val();
                var simtype = $(this).closest('.spcat_content.tab-active').find('.user-sim-type').val();

                //alert(selectedOpt +'===='+ pid + '==='+selNumber+'=='+selNumberPrice);
                console.log(selectedOpt);
                if(selectedOpt){
                    var validationErr = 0;
                    if(selectedOpt=='reservation'){
                        if (contactNum!="" && contactNum.length < 10){
                            $('.contact-same-error').addClass('d-none');
                            $('.contact-number-length-error').removeClass('d-none');
                            validationErr = 1;
                        }else if (contactNum == selNumber){
                            $('.contact-number-length-error').addClass('d-none');
                            $('.contact-same-error').removeClass('d-none');
                            validationErr = 1;
                        }
                    }

                    if ($(this).closest('.spcat_content.tab-active').find(".payment_method input[name='payment_option_val']:checked").length < 1  && selectedOpt=='reservation'){
                        $('.payment-method-error').removeClass('d-none');
                        validationErr = 1;
                    }

                    if(validationErr == 0){
                        if($("#iscustomerlogin").val()){
                            var numberAuthenticate = urlBuilder.build('simpurchase/index/checknumber');
                            var numbercheck= selNumber;
                            $.ajax({
                                method:"POST",
                                url: numberAuthenticate,
                                type: 'POST',
                                //showLoader: true,
                                data:{number:numbercheck},
                                success: function(data){
                                    console.log(data);
                                    if (data.is_error ) {
                                        var msg = data.message;
                                        displayLockNumberModal(msg);
                                        return false;
                                    } else {
                                        console.log("selectedOpt", selectedOpt);
                                        addSelectedPlanToCart(pid,selNumber,selNumberPrice,selNumberSecreatePrice, selNumberFullPrice,simtype,simPurchaseOpt, selectedOpt);
                                    }
                                }
                            });
                        }else{
                            displayLoginPopupModal(); return false;
                        }
                    }
                }
            });

            $(document).on('click','.action.search',function(){
                var search_val = $(this).closest('.spcat_content.tab-active').find('.number-search-container').find('#number-search').val();
                $(this).closest('.spcat_content.tab-active').find('.number-search-container').find('.number-search-error').addClass('d-none');
                if(search_val != '' && search_val.length >= 4)
                {
                    console.log('search val:'+search_val);
                    var pid = $(this).closest('.spcat_content.tab-active').find('.spproduct_id').val();
                    var ele = $(this);
                    var classid = $(this).closest('.spcat_content.tab-active').find('.user-sim-classid').val();
                    var classname = $(this).closest('.spcat_content.tab-active').find('.user-sim-classname').val();
                    getNumbers(ele,'free',pid,search_val,classid,classname);
                    $(this).closest('.spcat_content.tab-active').find('.select_number_container').removeClass('col-xl-12');
                    $(this).closest('.spcat_content.tab-active').find('.select_number_container').addClass('col-xl-7');
                    $(this).closest('.spcat_content.tab-active').find('.sp_order_summary').addClass('col-xl-5');
                    //$(this).closest('.spcat_content.tab-active').find('.sp_order_summary').show();
                } else {
                    $(this).closest('.spcat_content.tab-active').find('.number-search-container').find('.number-search-error').removeClass('d-none');
                }

                /* $(this).closest('.spcat_content.tab-active').find('.product-main-price').show();
                $(this).closest('.spcat_content.tab-active').find('.product-reservation-price').show();

                var reservationFees = $(this).closest('.spcat_content.tab-active').find('.order-number-reservation').val();
                var price = $(this).closest('.spcat_content.tab-active').find('.order-number-price').val();
                var totalPrice = parseInt(reservationFees) + parseInt(price);
                $(this).closest('.spcat_content.tab-active').find('.number_order_details').find('.sp_order_summary .order-total-wrapper .order-info-data.final-price').text(addCommas(totalPrice)+' '+currencyCode); */
            });

            $(document).on('input','#number-search',function(){
                var search_val = $(this).closest('.spcat_content.tab-active').find('.number-search-container').find('#number-search').val();
                $(this).closest('.spcat_content.tab-active').find('.number-search-container').find('.number-search-error').addClass('d-none');
                if(search_val == '')
                {
                    var pid = $(this).closest('.spcat_content.tab-active').find('.spproduct_id').val();
                    var ele = $(this);
                    search_val = "null";
                    var classid = $(this).closest('.spcat_content.tab-active').find('.user-sim-classid').val();
                    //getNumbers(ele,'free',pid,search_val,classid);
                    $('.spcat_content.tab-active').find('.select_number_container').removeClass('col-xl-12');
                    $('.spcat_content.tab-active').find('.select_number_container').addClass('col-xl-7');
                    $('.spcat_content.tab-active').find('.sp_order_summary').addClass('col-xl-5');
                    //$('.spcat_content.tab-active').find('.sp_order_summary').show();
                }
            });

            $(document).on('click','.spback',function(){
                $(this).closest('.spcat_content.tab-active').find('.select_number_container').removeClass('col-xl-7');
                $(this).closest('.spcat_content.tab-active').find('.select_number_container').addClass('col-xl-12');
                $(this).closest('.spcat_content.tab-active').find('.sp_order_summary').removeClass('col-xl-5');
                $(this).closest('.spcat_content.tab-active').find('.numbers-list-block').addClass('d-none');
                $(this).closest('.spcat_content.tab-active').find('.sp_order_summary').hide();
            });

            $(document).on('click','.number-item-container',function(){
                var currencyCode = config.currencyCode;
                var rate=config.rate;
                $(this).closest('.spcat_content.tab-active').find('.create_own_number_container').find('.number-item-container').removeClass('selected-number');
                $(this).closest('.spcat_content.tab-active').find('.create_own_number_container').find('.toggle-number-select').prop("checked",0);
                $(this).closest('.spcat_content.tab-active').find('.create_own_number_container').find('.toggle-number-select').removeAttr("checked");
                $(this).addClass('selected-number');
                $(this).closest('.spcat_content.tab-active').find('.toggle-number-select').prop("checked",1);
                var selNumber = $(this).closest('.spcat_content.tab-active').find('.create_own_number_container').find('.number-item-container.selected-number .msisdn-number').text();
                var selNumberPriceNew = $(this).closest('.spcat_content.tab-active').find('.create_own_number_container').find('.selected-number .toggle-number-select').attr("data-price");
                var selNumberResPriceNew = $(this).closest('.spcat_content.tab-active').find('.create_own_number_container').find('.selected-number .toggle-number-select-reservation-price').attr("data-price");
                var selNumberSecreatePrice = $(this).closest('.spcat_content.tab-active').find('.create_own_number_container').find('.selected-number .toggle-number-select-secreate-price').attr("data-price");
                var  selNumberPrice=parseInt(Number(selNumberPriceNew)* Number(rate));
                var  selNumberResPrice=parseInt(Number(selNumberResPriceNew)* Number(rate));
                var selNumberTotalPrice = Number(selNumberPrice) + Number(selNumberResPrice);
                $(this).closest('.spcat_content.tab-active').find('.create_own_number_container').find('.user-selected-number').val(selNumber);
                $(this).closest('.spcat_content.tab-active').find('.order-selected-number').html(selNumber);
                $(this).closest('.spcat_content.tab-active').find('.product-main-price .order-info-data').html(selNumberPrice.toLocaleString("en-US")+" "+currencyCode);
                $(this).closest('.spcat_content.tab-active').find('.product-main-price .order-number-price').val(selNumberPrice);
                $(this).closest('.spcat_content.tab-active').find('.product-reservation-price .order-info-data').html(selNumberResPrice.toLocaleString("en-US")+" "+currencyCode);
                $(this).closest('.spcat_content.tab-active').find('.product-reservation-price .order-number-reservation').val(selNumberResPrice);
                $(this).closest('.spcat_content.tab-active').find('.order-total-wrapper .order-info-data.final-price').html(selNumberTotalPrice.toLocaleString("en-US")+" "+currencyCode);
                var selectedOpt = $(this).closest('.spcat_content.tab-active').find(".number_purchase_options input[name='purchase_option_val']:checked").val();
                $(this).closest('.spcat_content.tab-active').find('.create_own_number_container .user-prepaid-option-full-price').val(selNumberPrice);
                $(this).closest('.spcat_content.tab-active').find('.create_own_number_container .user-prepaid-option-secreate-price').val(selNumberSecreatePrice);


                if(selectedOpt != undefined){
                    var selectedprice = '';
                    var finalCalculatedPrice = '';
                    if(selectedOpt.toLowerCase()=='buy'){
                        selectedprice = $('.spcat_content.tab-active .product-main-price .order-number-price').val();
                    } else {
                        //selectedprice = $('.product-reservation-price .order-number-reservation').val();
                        selectedprice = $('.selected-number .toggle-number-select-reservation-price').attr('data-price');
                        $('.product-reservation-price .order-number-reservation').val(selectedprice);
                    }
                    finalCalculatedPrice = parseInt(selectedprice);
                    $(this).closest('.spcat_content.tab-active').find('.create_own_number_container .user-prepaid-option-price').val(selectedprice);
                    $(this).closest('.spcat_content.tab-active').find('.number_order_details').find('.sp_order_summary .order-total-wrapper .order-info-data.final-price').text(finalCalculatedPrice.toLocaleString("en-US")+' '+currencyCode);
                }
            });

            $(document).on('click','.number_purchase_options .poption',function(){
                $(this).closest('.spcat_content.tab-active').find('.create_own_number_container').find('.poption').removeClass('selected_purchase_option');
                $(this).closest('.spcat_content.tab-active').find('.radio_options').find('.purchase_option_val').prop("checked",0);
                $(this).closest('.spcat_content.tab-active').find('.radio_options').find('.purchase_option_val').removeAttr("checked");
                $(this).addClass('selected_purchase_option');
                $(this).find('.purchase_option_val').prop("checked", 1);
                var selectedOpt = $(this).closest('.spcat_content.tab-active').find(".number_purchase_options input[name='purchase_option_val']:checked").val();
                $(this).closest('.spcat_content.tab-active').find('.create_own_number_container').find('.user-prepaid-option').val(selectedOpt.toLowerCase());
                if(selectedOpt){
                    var selectedprice = '';
                    var finalCalculatedPrice = '';
                    if(selectedOpt.toLowerCase()=='buy'){
                        $('.spcat_content.tab-active .product-main-price').show();
                        $('.spcat_content.tab-active .product-reservation-price').hide();
                        selectedprice = $('.spcat_content.tab-active .product-main-price .order-number-price').val();
                        $(this).closest('.spcat_content.tab-active').find('.contact_number_div').hide();
                        $(this).closest('.spcat_content.tab-active').find('.payment_method').hide();
                    } else {
                        $('.spcat_content.tab-active .product-main-price').hide();
                        $('.spcat_content.tab-active .product-reservation-price').show();
                        selectedprice = $('.product-reservation-price .order-number-reservation').val();
                        $(this).closest('.spcat_content.tab-active').find('.contact_number_div').show();
                        $(this).closest('.spcat_content.tab-active').find('.payment_method').show();
                    }

                    finalCalculatedPrice = parseInt(selectedprice);

                    /* var offerElement = $('.spcat_content.tab-active .order-number-offer');
                    if ($(offerElement).length !== 0 && $(offerElement).val() !== null) {
                        offerPrice = $(offerElement).val();
                        finalCalculatedPrice += parseInt(offerPrice);
                    }

                    var discountElement = $('.spcat_content.tab-active .order-number-discount');
                    if ($(discountElement).length !== 0 && $(discountElement).val() !== null) {
                        discountPrice = $(discountElement).val();
                        finalCalculatedPrice += parseInt(discountPrice);
                    }

                    var vatElement = $('.spcat_content.tab-active .order-number-vat');
                    if ($(vatElement).length !== 0 && $(vatElement).val() !== null) {
                        vatPrice = $(vatElement).val();
                        finalCalculatedPrice += parseInt(vatPrice);
                    } */

                    $(this).closest('.spcat_content.tab-active').find('.create_own_number_container .user-prepaid-option-price').val(selectedprice);
                    $(this).closest('.spcat_content.tab-active').find('.number_order_details').find('.sp_order_summary .order-total-wrapper .order-info-data.final-price').text(finalCalculatedPrice.toLocaleString("en-US")+' '+currencyCode);
                }
            });

            $(document).on('click','.payment_method .poption',function(){
                $(this).closest('.spcat_content.tab-active').find('.create_own_number_container').find('.payment_method .poption').removeClass('selected_purchase_option');
                $(this).addClass('selected_purchase_option');
                $(this).find('.payment_option_val').prop("checked", 1);
                var selectedOpt = $('.spcat_content.tab-active').find(".payment_method input[name='payment_option_val']:checked").val();
                $(this).closest('.spcat_content.tab-active').find('.create_own_number_container').find('.user-prepaid-payment').val(selectedOpt.toLowerCase());
                var selectedOptType = $('.spcat_content.tab-active').find(".payment_method input[name='payment_option_val']:checked").attr('payment-option');
                $(this).closest('.spcat_content.tab-active').find('.create_own_number_container').find('.user-prepaid-payment-type').val(selectedOptType);
            });
            $(document).on('click','.select_number_container .owl-item',function(){
                setTimeout(function(){
                        var selectedprice = $('.selected-number .toggle-number-select-reservation-price').attr('data-price');
                        if(selectedprice){
                            $('.product-reservation-price .order-number-reservation').val(selectedprice);
                        }
                    },
                2000);
            });
			$(".subcats_tab_contents .spselect_number").click(function() {
				 setTimeout(function() { 
				   $('.spcat_content.tab-active').find(".select_number_container").find('.number_options_buttons .owl-item.active').first().find('.create_own_no').click();
				}, 500);
			});
        });

        function addCommas(price) {
            price += '';
            var x = price.split('.');
            var x1 = x[0];
            var x2 = x.length > 1 ? '.' + x[1] : '';
            var rgx = /(\d+)(\d{3})/;
            while (rgx.test(x1)) {
                x1 = x1.replace(rgx, '$1' + ',' + '$2');
            }
            return x1 + x2;
        }

        var numbersResponse = null;
        var mediaQuery = '(max-width: 360px)';
        var numberCarouselDotTodisplay = 5;

        function getNumbers(ele, number_type = 'free', productId, number_search = '', classid='', classname='') {
            $('.spproduct_id').val(productId);
            var numberCarousel = $('.create_own_number_container').find('.numbers-list-container');
            $('.create_own_number_container').find('.number-selected').val(0);
            $('.create_own_number_container').find('.numbers-list-container').html('');
            var postData = [];
            postData.push(
                { name: 'number_type', value: number_type },
                { name: 'number_search', value: number_search },
                { name: 'product_id', value: productId },
                { name: 'classid', value: classid },
                { name: 'classname', value: classname }
            );

            $.ajax({
                url: urlBuilder.build('simpurchase/index/getnumbers'),
                type: 'POST',
                data: postData,
                dataType: 'json',
                showLoader: true,
                success: function (data) {
                    if (data.success && typeof data.message == 'object') {
                        $('.sp_order_summary').show();
                        numbersResponse = data;
                        var itemToCombine = 9;
                        if (window.matchMedia(mediaQuery).matches) {
                            itemToCombine = 10;
                            numberCarouselDotTodisplay = 3;
                        }
                        console.log('numbersResponse',numbersResponse);
                        updateNumberCarousel(ele, numbersResponse, itemToCombine, numberCarouselDotTodisplay);
                    } else {

                    }
                },
                error: function (data) {
                    $('.create_own_number_container').find('.numbers-list-container').html('');
                }
            });
        }

        function updateNumberCarousel(ele, data, itemToCombine, dotTodisplay) {
            var numberCarousel = $('.create_own_number_container').find('.numbers-list-container');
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
                        $('.create_own_number_container').find('.number-selected').val(1);
                        firstNumber = numberData.msisdn;
                    }
                    if(n%itemToCombine == 1){optStrs +='<div class="item">';}
                    optStrs +='<div class="number-item-container'+selectedClass+'"><label class="number-select radio-btn"><span class="msisdn-number">'+numberData.msisdn+'</span><input type="radio" name="number-selection" class="toggle-number-select" data-price="'+numberData.price+'" value="'+numberData.msisdn+'" '+checkedAttr+'><input type="radio" name="number-selection-reservation" class="toggle-number-select-reservation-price" data-price="'+numberData.reservation_price+'" value="'+numberData.msisdn+'" '+checkedAttr+'><input type="radio" name="number-selection-secreate" class="toggle-number-select-secreate-price" data-price="'+numberData.product_session_id+'" value="'+numberData.msisdn+'" '+checkedAttr+'><span class="checkmark"></span></label></div>';
                    if(n%itemToCombine == 0){optStrs +='</div>';}
                    if(n == totalCount && n%itemToCombine != 0){optStrs +='</div>';}
                    n++;
                }
                $('.create_own_number_container').find('.user-selected-number').text(firstNumber);
                numberCarousel.trigger('destroy.owl.carousel');
                numberCarousel.html(optStrs);
                var rtl = (config.storeLocale =='en_US') ? false : true;
                numberCarousel.owlCarousel({
                    items: 1,
                    loop: false,
                    nav: true,
                    dots: true,
                    rtl:rtl,
                    margin: 10
                });
                $('.create_own_number_container').find('.numbers-list-container .owl-dots').addClass('d-none');
                var j = 1;
                $('.create_own_number_container').find('.numbers-list-container .owl-dot').each(function() {
                    $(this).text($(this).index() + 1);
                    j++;
                });
                var curIndex = 0;
                var calcIndex = 0;
                var totalLength = $('.create_own_number_container').find('.numbers-list-container .owl-dot').length;
                var owlCarouselInterval;
                owlCarouselInterval = setInterval(function() {
                    if (totalLength > 0) {
                        calcIndex = dotTodisplay + curIndex;
                        $('.create_own_number_container').find('.numbers-list-container .owl-dot').each(function(i, el) {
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
                $('.create_own_number_container').find('.numbers-list-container .owl-dots').removeClass('d-none');
                $('.create_own_number_container').find('.numbers-list-block').removeClass('d-none');
                $('.create_own_number_container').find('.number-item-container.selected-number .toggle-number-select').trigger('click');
            }
        }

        function addSelectedPlanToCart(pid,selNumber,selNumberPrice,selNumberSecreatePrice,selNumberFullPrice,simtype,simPurchaseOpt,selectedOpt) {
            $('.number-selection-confirm').attr('disabled', true);
            var postData = [];
            var formKey = $.mage.cookies.get('form_key');
            var paytype = $('.spcat_content.tab-active').find('.user-prepaid-payment').val();
            var payoptiontype = $('.spcat_content.tab-active').find('.user-prepaid-payment-type').val();
            var simClassId = $('.spcat_content.tab-active').find(".user-sim-classid").val();
            var simClassName = $('.spcat_content.tab-active').find(".user-sim-classname").val();
            postData.push(
                { name: 'form_key', value: formKey },
                { name: 'product_id', value: pid },
                { name: 'config_product_id', value: pid },
                { name: 'number', value: selNumber },
                { name: 'number_type', value: 'free' },
                { name: (simPurchaseOpt=='buy' ? 'number_price': 'reservation_price'), value: selNumberPrice },
                { name: 'upfront_price', value: selNumberPrice },
                { name: 'sim_type', value: simtype },
                { name: 'sim_class_id', value: simClassId },
                { name: 'sim_class_name', value: simClassName },
                { name: 'pay_type', value: paytype },
                { name: 'pay_option_type', value: payoptiontype },
                { name: 'full_price', value: selNumberFullPrice },
                { name: 'product_session_id', value: selNumberSecreatePrice },
                { name: 'sim_option_type', value: selectedOpt }
            );
            if ($('.is-postpaid-user').val() == 1) {
                postData.push({
                    name: 'outstanding_bill_amount',
                    value: $('.outstanding-bill-amt').val()
                });
            }
            console.log('postData',postData);

            $.ajax({
                url: urlBuilder.build('buy-asiacell/index/addplantocart'),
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
                                window.location.href = urlBuilder.build('checkout/cart/?mobileApp=true');
                            } else {
                                var selectedPaymentOption = $('.sp_proceed').closest('.spcat_content.tab-active').find(".payment_method input[name='payment_option_val']:checked")
                                if(simPurchaseOpt=='reservation' && selectedPaymentOption.is('#cash_opt')){
                                    var redirectUrl = config.redirectUrl+'?quote_id='+result.quote_id;
                                    //window.location.href = redirectUrl;
                                    window.location.href = urlBuilder.build('checkout/cart');
                                }else{
                                    window.location.href = urlBuilder.build('checkout/cart');
                                }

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
                },
                error: function (data) {
                }
            });
        }

        // SIMSWAP JS
        var modal = $('#lock-number-modal');

        $('#lock-number-modal-close-btn').click(function() {
            hideSimswapErrorModal();
        });

        function displaySimswapErrorModal(msg) {
            modal.addClass('_show');
            $('#lock-number-modal-msg').html(msg);
        }

        function hideSimswapErrorModal() {
            modal.removeClass('_show');
        }

        $('#swap-submit').click(function() {
            $('.swapNumberFormatError').hide();
            $('.swapNumberLengthError').hide();
            $('.telephoneFormatError').hide();
            $('.telephoneLengthError').hide();
            $('.telephoneEmptyError').hide();
            $('.postcodeFormatError').hide();
            $('.termsAgreedError').hide();


            let swapNumber = $("#swap-number").val();
            let civilId = $("#civil-id").val();
            let telephoneNumber = $("#telephone").val();
            let postcode = $("#zip").val();
            let companyName = $("#company").val();

            let simswapValidationError = 0;

            var isValid = $('#form-validate').validation('isValid');
            if(!isValid){
                simswapValidationError = 1;
            }

            if(swapNumber != ""){
                $('.swapNumberEmptyError').hide();
                swapNumber = swapNumber.replace(/\+/g, "");
                if(/\D/.test(swapNumber)) {
                    $('.swapNumberFormatError').show();
                    simswapValidationError = 1;
                }else if(swapNumber.length < '10'){
                    $('.swapNumberLengthError').show();
                    simswapValidationError = 1;
                }
            }else{
                $('.swapNumberEmptyError').show();
                simswapValidationError = 1;
            }

            if($('#home-delivery').is(':checked') && $('#add-new-address').is(':checked')){
                if(telephoneNumber != ""){
                    if(/\D/.test(telephoneNumber)) {
                        $('.telephoneFormatError').show();
                        simswapValidationError = 1;
                    }else if(telephoneNumber.length < '10'){
                        $('.telephoneLengthError').show();
                        simswapValidationError = 1;
                    }
                } else{
                    $('.telephoneEmptyError').show();
                    simswapValidationError = 1;
                }



                if(postcode != ""){
                    if(/\D/.test(postcode)) {
                        $('.postcodeFormatError').show();
                        simswapValidationError = 1;
                    }
                }
            }else{
                $('.new-address-fields-container').hide();
            }

            if (!$('#terms_agreed').is(':checked')) {
                $('.termsAgreedError').show();
                simswapValidationError = 1;
            }

            if (!$('#add-new-address').is(':checked')) {
                    //case when existing address is selected
                    let selectedValue = $("input[name='home-delivery-options']:checked");
                    // $("#firstname").val(selectedValue.data("firstname"));
                    // $("#lastname").val(selectedValue.data("lastname"));
                    $("#company").val(selectedValue.data("company"));
                    $("#telephone").val(selectedValue.data("telephone"));
                    $("#street_1").val(selectedValue.data("street"));
                    $("#country").val(selectedValue.data("country_id"));
                    $("#custom_region").val(selectedValue.data("customregion"));
                    $("#city").val(selectedValue.data("city"));
                    $("#zip").val(selectedValue.data("postcode"));
            }else{
                //case when address form is submitted
                if ($("#form_region_id").val() !== '0') {
                    $("#custom_region").val($("#region_id").val());
                } else if ($("#form_region").val() !== null) {
                    $("#custom_region").val($("#region").val());
                } else {
                    $("#custom_region").val('');
                }
            }

            if ($('#save_address_book').is(':checked')) {
                $('#save_to_address_book_flag').val("true");
            }

            if (simswapValidationError == 0){
                var postData = [];
                var formKey = $.mage.cookies.get('form_key');
                postData.push(
                    { name: 'form_key', value: formKey },
                    { name: 'firstname', value: $("#firstname").val() },
                    { name: 'lastname', value: $("#lastname").val() },
                    { name: 'email', value: $("#email_address").val() },
                    { name: 'swap-number', value: $("#swap-number").val() },
                    { name: 'civil-id', value: $("#civil-id").val() },
                    { name: 'payment-mode', value: $("#payment-mode-cod").val() },
                    { name: 'terms_agreed', value: $("#terms_agreed").val() },
                    { name: 'create_address', value: $("#create_address").val() },
                    { name: 'company', value: $("#company").val() },
                    { name: 'telephone', value: $("#telephone").val() },
                    { name: 'street', value: $("#street_1").val() },
                    { name: 'country_id', value: $("#country").val() },
                    { name: 'custom_region', value: $("#custom_region").val() },
                    { name: 'city', value: $("#city").val() },
                    { name: 'postcode', value: $("#zip").val() },
                    { name: 'default_billing', value: $("#default_billing").val() },
                    { name: 'default_shipping', value: $("#default_shipping").val() },
                    { name: 'save_to_address_book_flag', value: $('#save_to_address_book_flag').val() },
                );

                $.ajax({
                    url: urlBuilder.build('simpurchase/index/simswap'),
                    type: 'POST',
                    data: postData,
                    dataType: 'json',
                    showLoader: true,
                    success: function (data) {
                        if (data.success) {
                            let quote_id = data.result;
                            if (quote_id > 0) {
                                window.location.href = urlBuilder.build('checkout/onepage/success');
                            } else {
                                displaySimswapErrorModal($.mage.__('Something went wrong. Please try again.'));
                            }
                        }else{
                            displaySimswapErrorModal($.mage.__('Something went wrong. Please try again.'));
                        }
                    },
                    error: function (data) {
                    }
                });
            } else {
                return false
            }
        });
    }
 });

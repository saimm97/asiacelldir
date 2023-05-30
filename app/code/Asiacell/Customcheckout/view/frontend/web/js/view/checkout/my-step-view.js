define(
  [
    'ko',
    'uiComponent',
    'underscore',
    'Magento_Checkout/js/model/step-navigator',
    'jquery',
    'mage/url',
    'Sparsh_MobileNumberLogin/js/intl-tel-input',
    'Sparsh_MobileNumberLogin/js/utils',
    'mage/translate',
    'Magento_Checkout/js/checkout-data',
    'Magento_Checkout/js/model/quote',
    'Magento_Catalog/js/price-utils',
    'uiRegistry'
  ],
  function (
    ko,
    Component,
    _,
    stepNavigator,
    $,
    url,
    intlTelInput,
    intlTelInputUtils,
    $t,
    checkoutData,
    quote,
    priceUtils,
    registry
  ) {
    'use strict';
    /**
    *
    * mystep - is the name of the component's .html template,
    * my_module - is the name of the your module directory.
    *
    */

    function getloginuserdata() {
      $('#second_step').removeClass('pbb-act');
      $('#first_step').addClass('pbb-act');
      var siteurl = url.build('customerlogindetails/index/index');
      $.ajax({
        type: 'POST',
        url: siteurl,
        showLoader: true,
        cache: false,
        success: function (response) {

          var data = $.parseJSON(response);
          console.log(data);
          if (data.message.trim() == 'true') {
            var firstname = data.sfname;
            var lastname = data.slname;
            var email = data.semail;
            var telephone = data.mobilenumber;
            if (telephone.substring(0, 3) == '965' && telephone.length >= 11) {
              telephone = telephone.substring(3, telephone.length);
            }
            telephone = telephone.toString().substring(0, 8);
            $('#firstname').val(firstname).keyup();
            $('#lastname').val(lastname).keyup();
            $('#email').val(email).keyup();
            $('#telephone').val(telephone).keyup();
            var discount= data.discount
            var discountammount1=priceUtils.formatPrice(discount, quote.getPriceFormat());
            discountammount1 = '-'+discountammount1;
            if(discount)
            {
            $('#dsp_coupon').html(data.couponcode);
            $('#base_subtotal').html(discountammount1);
            $('#applySHowDiscount').show();
            }
          }else{
            var discount= data.discount
            var discountammount1=priceUtils.formatPrice(discount, quote.getPriceFormat());
            discountammount1 = '-'+discountammount1;
            if(discount)
            {
            $('#dsp_coupon').html(data.couponcode);
            $('#base_subtotal').html(discountammount1);
            $('#applySHowDiscount').show();
            }          }
        }
      });
      var checkExist = setInterval(function () {
        if ($('#telephone').length) {
           var siteurl = url.build('customerlogindetails/index/index');
      $.ajax({
        type: 'POST',
        url: siteurl,
        showLoader: true,
        cache: false,
        success: function (response) {

          var data = $.parseJSON(response);
          if (data.message.trim() == 'true') {
            var discount= data.discount
            var discountammount1=priceUtils.formatPrice(discount, quote.getPriceFormat());
            discountammount1 = '-'+discountammount1;
            if(discount)
            {
            $('#dsp_coupon').html(data.couponcode);
            $('#base_subtotal').html(discountammount1);
            $('#applySHowDiscount').show();
            }
          }else{
            var discount= data.discount
            var discountammount1=priceUtils.formatPrice(discount, quote.getPriceFormat());
            discountammount1 = '-'+discountammount1;
            if(discount)
            {
            $('#dsp_coupon').html(data.couponcode);
            $('#base_subtotal').html(discountammount1);
            $('#applySHowDiscount').show();
            }
            
          }
        }
      });
          console.log("Exists!");
          clearInterval(checkExist);
          $('#telephone').intlTelInput({
            separateDialCode: true,
            autoPlaceholder: false,
            formatOnDisplay: false,
            preventInvalidNumbers: true,
            preferredCountries: [],
            allowDropdown: false,
            initialCountry: 'kw',
            onlyCountries: ["kw"],
            geoIpLookup: function (success, failure) {
              $.get("https://ipinfo.io", function () { }, "jsonp").always(function (resp) {
                var countryCode = (resp && resp.country) ? resp.country : '';
                success(countryCode);
              });
            },
            utilsScript: intlTelInputUtils
          });
        }
      }, 1000); // check every 1000ms


    }
    return Component.extend({
      defaults: {
        template: 'Asiacell_Customcheckout/checkout/mystep'
      },

      //add here your logic to display step,
      isVisible: ko.observable(false),

      initialize: function () {
        this._super();
        // register your step
        stepNavigator.registerStep(
          //step code will be used as step content id in the component template
          'mynewstep',
          //step alias                    
          'mynewstep',
          //step title value
          'My Step Title',
          //observable property with logic when display step or hide step
          this.isVisible,

          _.bind(this.navigate, this),

          /**
              * sort order value
              * 'sort order value' < 10: step displays before shipping step;
              * 10 < 'sort order value' < 20 : step displays between shipping and payment step
              * 'sort order value' > 20 : step displays after payment step
          */
          8
        );

        return this;
      },

      /**
        * The navigate() method is responsible for navigation between checkout step
        * during checkout. You can add custom logic, for example some conditions
        * for switching to your custom step
        */
      navigate: function () {
        var self = this;
        //getPaymentInformation().done(function () {
        self.isVisible(true);
        getloginuserdata();
        // });

      },


      navigateToNextStep: function () {
        /*login user data get*/


        var firstname = $('#firstname').val();
        var lastname = $('#lastname').val();
        var email = $('#email').val();
        var telephone = $('#telephone').val();
        var dialCode = $('#telephone').intlTelInput('getSelectedCountryData').dialCode;
        telephone = dialCode + telephone;
        var emailReg = /^([\w-\.]+@([\w-]+\.)+[\w-]{2,4})?$/;
        var regName = /^[a-zA-Z]+ [a-zA-Z]+$/;
        $(".error").remove();
        if (firstname == "") {
          $('#firstname').after('<span class="error">' + $t('Enter valid details to continue') + '</span>');
          return false;
        }
        if (lastname == "") {
          $('#lastname').after('<span class="error">' + $t('Enter valid details to continue') + '</span>');
          return false;
        }

        if ($('#email').val() == '') {
          $('#email').after('<span class="error">' + $t('email is required') + '</span>');
          return false;
        }
        else if (!emailReg.test(email)) {
          $("#email").after('<span class="error">' + $t('Enter a valid email address. Order confirmation and tracking details will be shared here') + '</span>');
          return false;
        }
        if ($('#telephone').val() == '') {
          $('#telephone').after('<span class="error">' + $t('telephone is required') + '</span>');
          return false;
        }
        if (telephone.length != 11) {
          $('#telephone').after('<span class="error">' + $t('Enter a valid mobile number to continue') + '</span>');
          return false;
        }
        //var siteurl=window.location.origin+"/customerquote/index/customerquote";
        var siteurl = url.build('customerquote/index/customerquote');
        $('#first_step').removeClass('pbb-act');
        $('#second_step').addClass('pbb-act');
        
        function callsecondstep() {
          //var siteurl1=window.location.origin+"/customerlogindetails";
          var siteurl1 = url.build('customerlogindetails/index/index');
          $.ajax({
            type: 'POST',
            url: siteurl1,
            showLoader: true,
            cache: false,
            success: function (response) {
              console.log(response);
              var data = $.parseJSON(response);
              if (data.message == 'true') {
                var firstname = data.sfname;
                var lastname = data.slname;
                var email = data.semail;
                var telephone = data.mobilenumber;
                $('#firstname1').val(firstname);
                $('#lastname1').val(lastname);
                $('#email1').val(email);
                $('#telephone1').val(telephone);

                $('input[name="username"]').val(email).focus();
                if (window.checkoutConfig.display_esimopt) {
                    console.log('if isEsimOptAvailable');
                    if (firstname != '') {
                        var dummyAddress = {
                            "firstname": firstname,
                            "lastname": lastname,
                            "street": {
                                "0": "",
                                "1": "",
                                "2": ""
                            },
                            "company": "",
                            "city": "Kuwait",
                            "custom_attributes": {
                                "avenu": $("div[name='shippingAddress.custom_attributes.avenu'] input").val(),
                                "governorate": $("div[name='shippingAddress.custom_attributes.governorate'] select").val(),
                                "area_city": $("div[name='shippingAddress.custom_attributes.area_city'] select").val()
                            },
                            "country_id": "KW",
                            "region": "",
                            "telephone": telephone,
                            "save_in_address_book": 0
                        };
                        console.log(checkoutData.getNewCustomerShippingAddress());
                        if (checkoutData.getNewCustomerShippingAddress()
                            && checkoutData.getNewCustomerShippingAddress() !== undefined
                            && checkoutData.getNewCustomerShippingAddress() != null
                        ) {
                            console.log('initialize::getNewCustomerShippingAddress');
                            dummyAddress = checkoutData.getNewCustomerShippingAddress();
                        }
                        checkoutData.setShippingAddressFromData(dummyAddress);
                        registry.async('checkoutProvider')(function (checkoutProvider) {
                            var shippingAddressData = checkoutData.getShippingAddressFromData();
                            if (shippingAddressData) {
                                checkoutProvider.set(
                                    'shippingAddress',
                                    $.extend(true, {}, checkoutProvider.get('shippingAddress'), shippingAddressData)
                                );
                            }
                        });
                    }
                }
                if (window.checkoutConfig.is_migration_order) {
                    console.log('if isMigrationOrder new');
                    if (firstname != '') {
                        var dummyAddress = {
                            "firstname": firstname,
                            "lastname": lastname,
                            "street": {
                                "0": "No delivery",
                                "1": "",
                                "2": ""
                            },
                            "company": "",
                            "city": "Kuwait",
                            "custom_attributes": {
                                "avenu": "",
                                "governorate": "",
                                "area_city": ""
                            },
                            "country_id": "KW",
                            "region": "",
                            "telephone": telephone,
                            "save_in_address_book": 0
                        }
                        if (dummyAddress.street && !_.isEmpty(dummyAddress.street[0])) {
                            checkoutData.setShippingAddressFromData(dummyAddress);
                            registry.async('checkoutProvider')(function (checkoutProvider) {
                                var shippingAddressData = checkoutData.getShippingAddressFromData();
                                if (shippingAddressData) {
                                    checkoutProvider.set(
                                        'shippingAddress',
                                        $.extend(true, {}, checkoutProvider.get('shippingAddress'), shippingAddressData)
                                    );
                                }
                            });
                        }
                    }
                }
              }
            }
          });
        }
        /*closw code*/

        stepNavigator.next();
      }
    });
  }
);

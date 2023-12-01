define(['jquery','mage/url','mage/validation','mage/translate'], function ($, urlBuilder) {
    'use strict';

    return function () {
            
            $(document).ready(function() {
            $(".qty").on("change paste keyup", function(event) {    
            event.preventDefault();
            var mainVal=$(this).closest('div').find('.itemvalue').val();
            var inputValue = $(this).val();
            if (inputValue != 0) {
               //console.log(inputValue); 
                    if (inputValue === mainVal) {
                        $(this).closest('div').find('.change_qty').css("display", "none");
                    } else {
                        $(this).closest('div').find('.change_qty').css("display", "block");
                    }
            }      
            });
             $(document).on('click', ".decrement_qty", function(e) {
                var oldVal = jQuery(this).parent().find("input").val();
                var mainVal=$(this).closest('div').find('.itemvalue').val();
                console.log(mainVal); 
                if (parseFloat(oldVal) >= 2) {
                    var newVal = parseFloat(oldVal) - 1;
                    jQuery(this).parent().find("input").val(newVal);
                    var changeVal= jQuery(this).parent().find("input").val();
                    //console.log(changeVal);
                    if (mainVal === changeVal) {
                        $(this).closest('div').find('.change_qty').css("display", "none");
                    } else {
                        $(this).closest('div').find('.change_qty').css("display", "block");
                    }
                }
            });

            $(document).on('click', ".increment_qty", function(e) {
                var oldVal = jQuery(this).parent().find("input").val();
                var mainVal=$(this).closest('div').find('.itemvalue').val();
                console.log(mainVal); 
                if (parseFloat(oldVal) >= 1) {
                    var newVal = parseFloat(oldVal) + 1;
                    jQuery(this).parent().find("input").val(newVal);
                    var changeVal= jQuery(this).parent().find("input").val();
                    //console.log(changeVal);
                    if (mainVal === changeVal) {
                        $(this).closest('div').find('.change_qty').css("display", "none");
                    } else {
                        $(this).closest('div').find('.change_qty').css("display", "block");
                    }
                    
                }
            });
            });
            var multi = $('#shopping-cart-table');
            $.each(multi,function () {
                $('.change_qty').on('click', function(e) {
                e.preventDefault(); 
                var qty = $(this).closest('div').find('.qty').val();
                var itemid = $(this).closest('div').find('.itemid').val();
                updateMinicart(qty,itemid);
                //console.log(qty);
                });
            });
            function updateMinicart(qty,itemid) {
                ajax('user/ajax/cartUpdate', {
                    item_id: itemid, 
                    item_qty: qty 
                });
            }
            function ajax(url, data) {
                $.extend(data, {
                    'form_key': $.mage.cookies.get('form_key')
                });
                $('body').trigger('processStart');
                $.ajax({
                    url: urlBuilder.build(url),
                    data: data,
                    type: 'post',
                    dataType: 'json',
                    context: this,
                }).done(function (response) {
                    //alert("cart items updated");
                    $('body').trigger('processStop');   
                    location.reload(true);
                    })
                    .fail(function (error) {
                        console.log(JSON.stringify(error));
                    });
            }

    }
})

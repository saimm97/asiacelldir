var quantity = 0;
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
                 quantity=0;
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
                quantity =1;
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
                    if(quantity == 1) {
                        updateDataLayer(data['item_id'],'add_to_cart',1)
                    }
                    else{
                        updateDataLayer(data['item_id'],'remove_from_cart',1)
                    }
                    })
                    .fail(function (error) {
                        console.log(JSON.stringify(error));
                    });
            }
            function updateDataLayer(id,event,reload)
            {$.ajax({
                    url: urlBuilder.build('general/index/product'),
                    type: 'POST',
                    data: {
                        id:id,
                        quantity:1
                    },
                    success: function(response) {
                        response = JSON.parse(response);
                        if(typeof dataLayer !== 'undefined') {
                            window.dataLayer = window.dataLayer || [];
                            dataLayer.push({
                                'event': event,
                                'ecommerce': {
                                    'currency': 'USD',
                                    'items': [{
                                        'item_name': response['item_name'],
                                        'item_id': response['item_id'],
                                        'price': response['price'],
                                        'item_brand': response['item_brand'],
                                        'item_category': response['item_category'],
                                        'item_category2': response['item_category2'],
                                        'item_category3': response['item_category3'],
                                        'item_category4': response['item_category4'],
                                        'item_category5': response['item_category5'],
                                        'item_variant': response['item_variant'],
                                        'quantity': response['quantity'],
                                        'item_list_name': response['item_list_name'],
                                        'item_list_id': response['item_list_id'],
                                        'index': response['index']
                                    }]
                                }

                            });
                        }
                        if(reload==1)
                        {
                            $('body').trigger('processStop');
                            location.reload(true);
                        }
                    },
                    error: function(xhr, status, error) {
                        if(reload==1)
                        {
                            $('body').trigger('processStop');
                            location.reload(true);
                        }
                    }
                });
            }
        $(document).on('click','a.action-delete', function(event) {
             var postData = $(this).data('post');
             updateDataLayer(postData['data']['id'],'remove_from_cart',0)

        });
    }
})

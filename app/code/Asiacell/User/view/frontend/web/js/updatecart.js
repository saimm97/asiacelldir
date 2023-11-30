define(['jquery','mage/url','mage/validation','mage/translate'], function ($, urlBuilder) {
    'use strict';

    return function () {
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

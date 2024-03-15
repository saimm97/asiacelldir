require([
    "mage/url",
    "jquery",
    "owl-carousel",
    "accordion",
], function (url,$) {
    $(document).ready(function() {
        function sendDataLayer(dataProductId,productName,productSku,productPriceAmount,categoryName) {
            window.dataLayer = window.dataLayer || [];
            dataLayer.push({
                'event': 'add_to_cart',
                'ecommerce': {
                    'currency': 'USD',
                    'items': [{
                        'item_name': productName,
                        'item_id': dataProductId,
                        'price': parseFloat(productPriceAmount),
                        'item_brand': 'undefined',
                        'item_category': categoryName,
                        'item_category2': 'undefined',
                        'item_category3': 'undefined',
                        'item_category4': 'undefined',
                        'item_category5': 'undefined',
                        'item_variant': productSku,
                        'quantity': 1,
                        'item_list_name': 'undefined',
                        'item_list_id': 'undefined',
                        'index': 'undefined'
                    }]
                }
            });


        }
        $("#product_addtocart_form").submit(function(e) {
            var productName = $(this).closest('.product-item-info').find('.product-item-link').text().trim();
            var productSku = $(this).data('product-sku');
            var dataProductId = $(this).closest('.product-item-info').find('.price-box').attr('data-product-id');
            var productPriceAmount = $(this).closest('.product-item-info').find('.price-box').attr('data-price-box', 'product-id-' + $(this).find('input[name="product"]').val()).find('.price-wrapper').attr('data-price-amount');
            var activeCategory = $(".item.div1.active");
            var categoryName = activeCategory.find('.custom-category-name').text().trim();
            console.log("Product id ",dataProductId)
            console.log('Product Name:', productName);
            console.log('Product SKU:', productSku);
            console.log('Product Price:', productPriceAmount);
            console.log('Category name:', categoryName);
            sendDataLayer(dataProductId,productName,productSku,productPriceAmount,categoryName);
            })
        $("form[data-role='tocart-form']").submit(function(e) {
            debugger;
            var productName = $(this).closest('.product-item-info').find('.product-item-link').text().trim();
            var productSku = $(this).data('product-sku');
            var dataProductId = $(this).closest('.product-item-info').find('.price-box').attr('data-product-id');
            var productPriceAmount = $(this).closest('.product-item-info').find('.price-box').attr('data-price-box', 'product-id-' + $(this).find('input[name="product"]').val()).find('.price-wrapper').attr('data-price-amount');
            var activeCategory = $(".item.div1.active");
            var categoryName = activeCategory.find('.custom-category-name').text().trim();
            console.log("Product id ",dataProductId)
            console.log('Product Name:', productName);
            console.log('Product SKU:', productSku);
            console.log('Product Price:', productPriceAmount);
            console.log('Category name:', categoryName);
            sendDataLayer(dataProductId,productName,productSku,productPriceAmount,categoryName);
        });

    });


    /*Equalize Heights of Divs Start Here*/
    $.fn.equalizeHeights = function() {
        return this.height(Math.max.apply(this, $(this).map(function(i,e){ return $(e).height() }).get()))
    }
    /*Equalize Heights of Divs End Here*/
    $('.products-grid strong.product.name.product-item-name').equalizeHeights();

     $(window).scroll(function(){
        var st = $(window).scrollTop();
        var ot = $('.subcats_tab_contents').height();

        if (st >= ot) {
            $('.tabouter').addClass('fixed-header');
        }
        else {
            $('.tabouter').removeClass('fixed-header');
        }
    });

});

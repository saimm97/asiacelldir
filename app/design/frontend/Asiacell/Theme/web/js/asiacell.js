require([
    "mage/url",
    "jquery",
    "owl-carousel",
    "accordion",
], function (url,$) {
    $(document).ready(function() {
        function sendDataLayer(dataProductId,productName,productSku,productPriceAmount,brandValue,itemVariables1,itemVariables2,itemVariables3,itemVariables4,itemVariables5,quantity) {
            window.dataLayer = window.dataLayer || [];
            dataLayer.push({
                'event': 'add_to_cart',
                'ecommerce': {
                    'currency': 'USD',
                    'items': [{
                        'item_name': productName,
                        'item_id': dataProductId,
                        'price': parseFloat(productPriceAmount),
                        'item_brand':brandValue ,
                        'item_category': itemVariables1,
                        'item_category2': itemVariables2,
                        'item_category3': itemVariables3,
                        'item_category4': itemVariables4,
                        'item_category5': itemVariables5,
                        'item_variant': productSku,
                        'quantity': quantity,
                        'item_list_name': 'undefined',
                        'item_list_id': 'undefined',
                        'index': 'undefined'
                    }]
                }
            });


        }
        $("#product_addtocart_form").submit(function(e) {
            var $this = $(this);
            var productSku = $this.data('product-sku');
            var productName = productSku;
            var dataProductId = $this.find('input[name="product"]').val();
            var productPriceAmount = $('.price-box .price-wrapper').attr('data-price-amount');
            var quantity = $('#qty').val();
            var items = $('.breadcrumbs .items .item:not(:first-child):not(:last-child)').map(function() {
                return $(this).text().trim();
            }).get();
            console.log('Quantity:', quantity);
            console.log("Product id ", dataProductId);
            console.log('Product Name:', productName);
            console.log('Product SKU:', productSku);
            console.log('Product Price:', productPriceAmount);
            var brandName = $('.brand-name').text().trim().replace('Brand : ', '');
            brandName = brandName === '' ? 'undefined' : brandName;
            var itemVariables = {};
            for (var i = 0; i < 5; i++) {
                itemVariables['item_category' + (i + 1)] = i < items.length ? items[i] : 'undefined';
            }
            console.log("Brand name",brandName);
            sendDataLayer(dataProductId,productName,productSku,productPriceAmount,brandName,itemVariables['item_category1'],itemVariables['item_category2'],itemVariables['item_category3'],itemVariables['item_category4'],itemVariables['item_category5'],quantity);
        });

        $("form[data-role='tocart-form']").submit(function(e) {
                var $this = $(this);
                var productSku = $this.data('product-sku');
                var productName = productSku;
                var dataProductId = $this.find('input[name="product"]').val();
                var productPriceAmount = $('.price-box .price-wrapper').attr('data-price-amount');
                var activeCategory = $(".item.div1.active");
                var categoryName = activeCategory.find('.custom-category-name').text().trim();
                var quantity = $('#qty').val();
                console.log('Quantity:', quantity);
                console.log("Product id ", dataProductId);
                console.log('Product Name:', productName);
                console.log('Product SKU:', productSku);
                console.log('Product Price:', productPriceAmount);
                console.log('Category name:', categoryName);
                if (categoryName == '') {
                    categoryName = 'undefined'
                }
                if (quantity == '' || quantity == undefined) {
                    quantity = 1;
                }
                sendDataLayer(dataProductId, productName, productSku, productPriceAmount, "undefined", categoryName, "undefined", "undefined", "undefined", "undefined",quantity);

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

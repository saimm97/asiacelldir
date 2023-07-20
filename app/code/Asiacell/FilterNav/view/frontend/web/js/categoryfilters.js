require(['jquery','mage/translate'], function($) {
    $('.mst-nav__state-filter').prepend(`<strong>${$.mage.__("Catalogue")}</strong>`);
    $('.filter-label').css('display','block');
    $('.filter-options-content').hide();

    $('.filter-options-title').click(function () {
        if($(this).hasClass('active')) {
            $(this).removeClass("active");
            $(this).next('.filter-options-content').hide();
        }
        else {
            $(this).addClass("active");
            $(this).next('.filter-options-content').show();
        }
    });

    if (screen.width <= 769) {
        $('.filter-content').hide();
        $('.filter-title').click(function () {
            if($('.filter-content').is(':hidden')) {
                $('.filter-content').show();
            } else {
                $('.filter-content').hide();
            }
        })
    }

    $(document).ready(function() {
        let childElement = $('#m_show_in_stock_only\\[1\\]');
        if (childElement.length > 0) {
            let parentElement = childElement.parents().eq(4);
            parentElement.css('display', 'block');
        }
    });

});

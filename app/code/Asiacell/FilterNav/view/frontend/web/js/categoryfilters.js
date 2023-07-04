require(['jquery'], function($) {
    $('.filter-current').prepend("<strong>Catalogue</strong>" );
    $('.filter-label').css('display','block');



    $('.filter-options-title').click(function () {

        if($(this).hasClass('active')) {
            $(this).removeClass("active");
        }
        else {
            $(this).addClass("active");
        }
    })

});

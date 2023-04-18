require([
    "jquery",
    "owl-carousel",
    "accordion"
], function ($) {
    /* Get browser */
    $.each($.browser, function(i) {
        $('body').addClass(i);
        return false;  
    });
    /* Get OS */
    var os = [
        'iphone',
        'ipad',
        'mac',
        'windows',
        'linux'
    ];
    var match = navigator.appVersion.toLowerCase().match(new RegExp(os.join('|')));
    if (match) {
        $('body').addClass(match[0]);
    };
    /* Get browser end */

});

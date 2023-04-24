define([
    "jquery",
    "jquery/ui"
], function($){
    "use strict";
     
    function main(config, element) {
        var $element = $(element);
        var AjaxUrl = config.AjaxUrl;
    $(document).on('input','#email',function(e){
      var re = /([A-Z0-9a-z_-][^@])+?@[^$#<>?]+?\.[\w]{2,4}/.test(this.value);
        console.log(this.value);
        if(!re) {
            $('#error').show();
        } else {
            checkEmail(this.value);
        }
    });
    var emailCheckUrl = "<?php echo $this->getUrl().'user/index/check/'?>";
        function checkEmail(emailInput){
           $.ajax({
            method:"POST",
            url: AjaxUrl,
            type: 'POST',
            data:{emailId:emailInput},
            success: function(data){
                //console.log(data);
                if (data.customer== true) {
                   $(".display").show(); $("#error").hide();
                }else{ $(".display").hide(); $("#error").show(); }
            }
          });
        }
         

    };
return main;
     
     
});
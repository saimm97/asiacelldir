 require([
    "jquery",
    "Magento_Ui/js/modal/modal"
    ],function($, modal) {

     $('#selectRegistrationError').hide();


    var options = {
    type: 'popup',
    responsive: true,
    modalClass: 'registration-type-modal',
    buttons: [{
    text: $.mage.__('Back'),
    class: 'action primary back-btn',
    click: function () {
    this.closeModal();
}},
    {
        text: $.mage.__('Continue'),
        id: 'continueBtn',
        class: 'action primary continue-btn',
        click: function ()
        {

            if($('input[type="radio"]:checked').val() == 'customernew')
            {
                window.location.href =  $('#accountUrl').val() ;
            }
            else if ($('input[type="radio"]:checked').val() == 'vendornew')
            {
                window.location.href =  $('#vendorRegistrationUrl').val() ;
            }
            else
            {
                $('#selectRegistrationError').show();
            }
       }
    }]
    };
        var popup = modal(options, $('#modal'));
        $("#createAccount").click(function() {
        window.location.href =  $('#accountUrl').val() ;
        //$('#modal').css('display','block');
        //$('#modal').modal('openModal');
    });

     $(document).ready(function() {
         $('#customer').prop('checked', true);
         $('input[type="radio"][value="vendornew"]').on('change', function() {
             $('input[type="radio"][value="customernew"]').prop('checked', false);
         });
     });
});


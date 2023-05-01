 require([
    "jquery",
    "Magento_Ui/js/modal/modal"
    ],function($, modal) {

     console.log(this);
    var options = {
    type: 'popup',
    responsive: true,
    buttons: [{
    text: $.mage.__('Back'),
    class: '',
    click: function () {
    this.closeModal();
}},
    {
        text: $.mage.__('Continue'),
        id: 'continueBtn',
        class: '',
        click: function () {
        if($('input[type="radio"]:checked').val() == 'customer') {
        window.location.href =  $('#customerRegistrationUrl').val() ;
    } else if ($('input[type="radio"]:checked').val() == 'vendor') {
            window.location.href =  $('#vendorRegistrationUrl').val() ;
    } else {
        alert('Please Select a profile type registration') ;
    }
        }
    }]
    };
        var popup = modal(options, $('#modal'));
        $("#createAccount").click(function() {
        $('#modal').modal('openModal');
    });

});

require([
    "jquery",
    "Magento_Ui/js/modal/modal"
], function($, modal) {
    var options = {
        type: 'popup',
        responsive: true,
        modalClass: 'store-pickup-modal',
        buttons: []
    };

    var popup = modal(options, $('#storePickupModal'));

    $('#storePickupModalBtn').on('click', function() {
        $('#storePickupModal').modal('openModal');
    });

});

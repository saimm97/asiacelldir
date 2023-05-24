var config = {
    map: {
        '*': {
            intlTelInput: 'Asiacell_Registration/js/intl-tel-input',
            intlTelInputUtils: 'Asiacell_Registration/js/utils',
            countryCode: 'AsicCell_Registration/js/country-code'
        }
    },
    shim: {
        intlTelInput: {
            deps: ['jquery']
        }
    }
};

var config = {
    map: {
        '*': {
            intlTelInput: 'AsiaCell_Registration/js/intl-tel-input',
            intlTelInputUtils: 'AsiaCell_Registration/js/utils',
            countryCode: 'AsiaCell_Registration/js/country-code'
        }
    },
    shim: {
        intlTelInput: {
            deps: ['jquery']
        }
    }
};

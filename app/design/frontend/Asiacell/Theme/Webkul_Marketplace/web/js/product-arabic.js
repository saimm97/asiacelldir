define([
    "jquery",
    'mage/template'
], function ($, mageTemplate) {
    'use strict';
    $.widget('mage.productArabic', {
        options: {},
        _create: function () {
            var self = this;
            var arabicProgressTmpl = mageTemplate(self.options.templateId);
            var tmpl, name, description, shortDescription;
            $('#arabic_name').on('input', function (event) {
                name = $(this).val();
                tmpl = arabicProgressTmpl({
                    data: {
                        arabic_name: name,
                        arabic_description: description,
                        arabic_short_description: shortDescription
                    }
                });
                $(self.options.arabicSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
            $('#arabic_description').on('input', function (event) {
                description = $(this).val();
                tmpl = arabicProgressTmpl({
                    data: {
                        arabic_name: name,
                        arabic_description: description,
                        arabic_short_description: shortDescription
                    }
                });
                $(self.options.arabicSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
            $('#arabic_short_description').on('input', function (event) {
                shortDescription = $(this).val();
                tmpl = arabicProgressTmpl({
                    data: {
                        arabic_name: name,
                        arabic_description: description,
                        arabic_short_description: shortDescription
                    }
                });
                $(self.options.arabicSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            }); 
        }
    });
    return $.mage.productArabic;
});
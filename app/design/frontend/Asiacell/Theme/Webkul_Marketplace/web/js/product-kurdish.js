define([
    "jquery",
    'mage/template'
], function ($, mageTemplate) {
    'use strict';
    $.widget('mage.productKurdish', {
        options: {},
        _create: function () {
            var self = this;
            var kurdishProgressTmpl = mageTemplate(self.options.templateId);
            var tmpl, name, description, shortDescription;
            $('#kurdish_name').on('input', function (event) {
                name = $(this).val();
                tmpl = kurdishProgressTmpl({
                    data: {
                        kurdish_name: name,
                        kurdish_description: description,
                        kurdish_short_description: shortDescription
                    }
                });
                $(self.options.kurdishSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
            $('#kurdish_description').on('input', function (event) {
                description = $(this).val();
                tmpl = kurdishProgressTmpl({
                    data: {
                        kurdish_name: name,
                        kurdish_description: description,
                        kurdish_short_description: shortDescription
                    }
                });
                $(self.options.kurdishSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
            $('#kurdish_short_description').on('input', function (event) {
                shortDescription = $(this).val();
                tmpl = kurdishProgressTmpl({
                    data: {
                        kurdish_name: name,
                        kurdish_description: description,
                        kurdish_short_description: shortDescription
                    }
                });
                $(self.options.kurdishSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            }); 
        }
    });
    return $.mage.productKurdish;
});
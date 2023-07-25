define([
    "jquery",
    'mage/template'
], function ($, mageTemplate) {
    'use strict';
    var initializeData = function (self, fieldData) {
        console.log(fieldData[0].value);
        var arabicProgressTmpl = mageTemplate(self.options.templateId);
        var tmpl, name, description, shortDescription, metaTitle, metaKeyword, metaDescription;
        tmpl = arabicProgressTmpl({
            data: {
                arabic_name: name,
                arabic_description: description,
                arabic_short_description: shortDescription,
                arabic_meta_title: metaTitle,
                arabic_meta_keyword: metaKeyword,
                arabic_meta_description: metaDescription,
            }
        });
        $(self.options.arabicSectionId).remove();
        $(self.options.mainProductId).after(tmpl);
    };

    $.widget('mage.productArabic', {
        options: {},
        _create: function () {
            var self = this;
            var arabicProgressTmpl = mageTemplate(self.options.templateId);
            var tmpl, name, description, shortDescription, metaTitle, metaKeyword, metaDescription;
            $(document).ready(function() {
                name = $('#arabic_name').val();
                description = $('#arabic_description').val();
                shortDescription = $('#arabic_short_description').val();
                metaTitle = $('#arabic_meta_title').val();
                metaKeyword = $('#arabic_meta_keyword').val();
                metaDescription = $('#arabic_meta_description').val();
                tmpl = arabicProgressTmpl({
                    data: {
                        arabic_name: name,
                        arabic_description: description,
                        arabic_short_description: shortDescription,
                        arabic_meta_title: metaTitle,
                        arabic_meta_keyword: metaKeyword,
                        arabic_meta_description: metaDescription,
                    }
                });
                $(self.options.arabicSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
            $('#arabic_name').on('input', function () {
                name = $(this).val();
                tmpl = arabicProgressTmpl({
                    data: {
                        arabic_name: name,
                        arabic_description: description,
                        arabic_short_description: shortDescription,
                        arabic_meta_title: metaTitle,
                        arabic_meta_keyword: metaKeyword,
                        arabic_meta_description: metaDescription,
                    }
                });
                $(self.options.arabicSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
                var data = [{ "key" : "1", "value" : name }];
                //initializeData(self, data);
            });
            $('#arabic_description').on('input', function () {
                description = $(this).val();
                tmpl = arabicProgressTmpl({
                    data: {
                        arabic_name: name,
                        arabic_description: description,
                        arabic_short_description: shortDescription,
                        arabic_meta_title: metaTitle,
                        arabic_meta_keyword: metaKeyword,
                        arabic_meta_description: metaDescription,
                    }
                });
                $(self.options.arabicSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
            $('#arabic_short_description').on('input', function () {
                shortDescription = $(this).val();
                tmpl = arabicProgressTmpl({
                    data: {
                        arabic_name: name,
                        arabic_description: description,
                        arabic_short_description: shortDescription,
                        arabic_meta_title: metaTitle,
                        arabic_meta_keyword: metaKeyword,
                        arabic_meta_description: metaDescription,
                    }
                });
                $(self.options.arabicSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
            $('#arabic_meta_title').on('input', function () {
                metaTitle = $(this).val();
                tmpl = arabicProgressTmpl({
                    data: {
                        arabic_name: name,
                        arabic_description: description,
                        arabic_short_description: shortDescription,
                        arabic_meta_title: metaTitle,
                        arabic_meta_keyword: metaKeyword,
                        arabic_meta_description: metaDescription,
                    }
                });
                $(self.options.arabicSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
            $('#arabic_meta_keyword').on('input', function () {
                metaKeyword = $(this).val();
                tmpl = arabicProgressTmpl({
                    data: {
                        arabic_name: name,
                        arabic_description: description,
                        arabic_short_description: shortDescription,
                        arabic_meta_title: metaTitle,
                        arabic_meta_keyword: metaKeyword,
                        arabic_meta_description: metaDescription,
                    }
                });
                $(self.options.arabicSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
            $('#arabic_meta_description').on('input', function () {
                metaDescription = $(this).val();
                tmpl = arabicProgressTmpl({
                    data: {
                        arabic_name: name,
                        arabic_description: description,
                        arabic_short_description: shortDescription,
                        arabic_meta_title: metaTitle,
                        arabic_meta_keyword: metaKeyword,
                        arabic_meta_description: metaDescription,
                    }
                });
                $(self.options.arabicSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
        }
    });
    return $.mage.productArabic;
});
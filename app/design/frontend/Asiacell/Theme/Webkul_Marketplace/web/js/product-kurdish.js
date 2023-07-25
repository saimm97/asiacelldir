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
            var tmpl, name, description, shortDescription, metaTitle, metaKeyword, metaDescription;
            $(document).ready(function() {
                name = $('#kurdish_name').val();
                description = $('#kurdish_description').val();
                shortDescription = $('#kurdish_short_description').val();
                metaTitle = $('#kurdish_meta_title').val();
                metaKeyword = $('#kurdish_meta_keyword').val();
                metaDescription = $('#kurdish_meta_description').val();
                tmpl = kurdishProgressTmpl({
                    data: {
                        kurdish_name: name,
                        kurdish_description: description,
                        kurdish_short_description: shortDescription,
                        kurdish_meta_title: metaTitle,
                        kurdish_meta_keyword: metaKeyword,
                        kurdish_meta_description: metaDescription,
                    }
                });
                $(self.options.kurdishSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
            $('#kurdish_name').on('input', function (event) {
                name = $(this).val();
                tmpl = kurdishProgressTmpl({
                    data: {
                        kurdish_name: name,
                        kurdish_description: description,
                        kurdish_short_description: shortDescription,
                        kurdish_meta_title: metaTitle,
                        kurdish_meta_keyword: metaKeyword,
                        kurdish_meta_description: metaDescription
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
                        kurdish_short_description: shortDescription,
                        kurdish_meta_title: metaTitle,
                        kurdish_meta_keyword: metaKeyword,
                        kurdish_meta_description: metaDescription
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
                        kurdish_short_description: shortDescription,
                        kurdish_meta_title: metaTitle,
                        kurdish_meta_keyword: metaKeyword,
                        kurdish_meta_description: metaDescription
                    }
                });
                $(self.options.kurdishSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
            $('#kurdish_meta_title').on('input', function (event) {
                metaTitle = $(this).val();
                tmpl = kurdishProgressTmpl({
                    data: {
                        kurdish_name: name,
                        kurdish_description: description,
                        kurdish_short_description: shortDescription,
                        kurdish_meta_title: metaTitle,
                        kurdish_meta_keyword: metaKeyword,
                        kurdish_meta_description: metaDescription
                    }
                });
                $(self.options.kurdishSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
            $('#kurdish_meta_keyword').on('input', function (event) {
                metaKeyword = $(this).val();
                tmpl = kurdishProgressTmpl({
                    data: {
                        kurdish_name: name,
                        kurdish_description: description,
                        kurdish_short_description: shortDescription,
                        kurdish_meta_title: metaTitle,
                        kurdish_meta_keyword: metaKeyword,
                        kurdish_meta_description: metaDescription
                    }
                });
                $(self.options.kurdishSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
            $('#kurdish_meta_description').on('input', function (event) {
                metaDescription = $(this).val();
                tmpl = kurdishProgressTmpl({
                    data: {
                        kurdish_name: name,
                        kurdish_description: description,
                        kurdish_short_description: shortDescription,
                        kurdish_meta_title: metaTitle,
                        kurdish_meta_keyword: metaKeyword,
                        kurdish_meta_description: metaDescription
                    }
                });
                $(self.options.kurdishSectionId).remove();
                $(self.options.mainProductId).after(tmpl);
            });
        }
    });
    return $.mage.productKurdish;
});
define(
    ['jquery', 'Ooredoo_Onboarding/js/configurable-swatch-renderer'], function ($, configurableSwatchRenderer) {
        'use strict';

        return function (widget) {
            $.widget('mage.SwatchRenderer', widget, {
                _UpdatePrice: function () {
                    configurableSwatchRenderer.switcher(this.options.jsonConfig, this.getProduct());

                    this._super();
                },
            });

            return $.mage.SwatchRenderer;
        };
    });

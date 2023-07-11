/**
 * Magedelight
 * Copyright (C) 2019 Magedelight <info@magedelight.com>
 *
 * @category Magedelight
 * @package Magedelight_Storepickup
 * @copyright Copyright (c) 2019 Mage Delight (http://www.magedelight.com/)
 * @license http://opensource.org/licenses/gpl-3.0.html GNU General Public License,version 3 (GPL-3.0)
 * @author Magedelight <info@magedelight.com>
 */

define(
    [
        'jquery',
        'uiRegistry',
        'uiComponent',
        'ko',
        'Magedelight_Storepickup/js/action/set-pickup-date',
        'Magedelight_Storepickup/js/action/get-store-time',
        'mageUtils',
        'mage/calendar'
    ], function (
        $,
        registry,
        Component,
        ko,
        setPickupDateAction,
        getStoreTimeAction,
        utils
    ) {
    'use strict';
        var self;
        var config = {
            'pickupStore': '[name="pickup_store"]',
            'pickupStoreDate': '[name="pickup_date"]'
        };
        return Component.extend({
            defaults: {
                template: 'Magedelight_Storepickup/checkout/shipping/store-pickup-date'
            },
            canVisibleDateBlock: ko.observable(false),
            holidayDays: ko.observableArray(),
            storeTimeOptionValue: '',
            canVisibleTimeBlock: ko.observable(false),
            storeTimeSloteObj: ko.observableArray(),

            /**
             * Initialize
             */
            initialize: function () {
                self = this;
                this._super();
                this.pickupDate();
                this.getHoliday();
            },

            /**
             * Create Date Picker
             *
             * @param responseData
             * @returns {exports}
             */
            pickupDate: function (responseData) {
                self.holidayDays(responseData);
                var noday = '';
                var format = 'yy-mm-dd';

                function unavailable(date) {
                    var day = $.datepicker.formatDate('mm-dd-yy',date);

                    if(Array.isArray(self.holidayDays().closeDay) && self.holidayDays().closeDay.length > 0) {
                        if(self.holidayDays().closeDay.includes(date.getDay())) {
                            return [false,''];
                        }
                    }

                    if(Array.isArray(self.holidayDays().normalHoliday) && self.holidayDays().normalHoliday.length > 0) {
                        if(self.holidayDays().normalHoliday.includes(day)) {
                            return [false,''];
                        }
                    }

                    if(Array.isArray(self.holidayDays().shippingHoliday) && self.holidayDays().shippingHoliday.length > 0) {
                        if(self.holidayDays().shippingHoliday.includes(day)) {
                            return [false,''];
                        }
                    }

                    if(Array.isArray(self.holidayDays().repetitiveHoliday) && self.holidayDays().repetitiveHoliday.length > 0) {
                        if(self.holidayDays().repetitiveHoliday.includes($.datepicker.formatDate('m-d',date))) {
                            return [false,''];
                        }
                    }
                    return [true,''];
                }

                ko.bindingHandlers.datepicker = {
                    init: function (element, valueAccessor, allBindingsAccessor) {
                        var $el = $(element);
                        //initialize datepicker
                        if(noday) {
                            // noinspection JSDuplicatedDeclaration
                            var options = {
                                minDate: 0,
                                dateFormat:format,
                                hideIfNoPrevNext: true,
                            };
                        } else {
                            // noinspection JSDuplicatedDeclaration
                            var options = {
                                minDate: 0,
                                dateFormat:format,
                                hideIfNoPrevNext: true,
                                beforeShowDay: function(date) {
                                    return unavailable(date);
                                }
                            };
                        }

                        $el.datepicker(options);

                        var writable = valueAccessor();
                        if (!ko.isObservable(writable)) {
                            var propWriters = allBindingsAccessor()._ko_property_writers;
                            if (propWriters && propWriters.datepicker) {
                                writable = propWriters.datepicker;
                            } else {
                                return;
                            }
                        }
                        writable($(element).datepicker("getDate"));
                    },
                    update: function (element, valueAccessor) {
                        var widget = $(element).data("DatePicker");
                        if (widget) {
                            var date = ko.utils.unwrapObservable(valueAccessor());
                            widget.date(date);
                        }
                    }
                };
                return this;
            },

            /**
             * Get Holiday Information
             *
             */
            getHoliday: function () {
                var responseHoliday = {};
                $(document).on('change',config.pickupStore,function(){
                    if($(config.pickupStore).val() !== "" && window.checkoutConfig.IsPickupDateEnabel === true){
                        self.canVisibleDateBlock(true);
                        $(config.pickupStoreDate).val('');
                        self.canVisibleTimeBlock(false);
                        var value = $(config.pickupStore).val();
                        setPickupDateAction(value).done(
                            function (response) {
                                responseHoliday['normalHoliday'] = response[0]['dates']['normal'];
                                responseHoliday['shippingHoliday'] = response[0]['dates']['shipping_off_day'];
                                responseHoliday['repetitiveHoliday'] = response[0]['dates']['repetitive'];
                                responseHoliday['closeDay'] = response[0]['days'];
                                self.pickupDate(responseHoliday);
                            }
                        );
                    } else {
                        self.canVisibleDateBlock(false);
                        self.canVisibleTimeBlock(false);
                        self.holidayDays('');
                    }
                });
            },

            /**
             * Get Store Time
             *
             * @returns {*|Array}
             */
            getStoreTimeOption: function() {
                return _.map(self.storeTimeSloteObj(), function(value, key) {
                    return {
                        'value': value,
                        'label': value
                    }
                });
            },

            /**
             * Change Store Time
             *
             */
            changeStoreTime: function () {
                var dateVal = $(config.pickupStoreDate).val();
                var storeVal = $(config.pickupStore).val();
                if(dateVal !== "" && window.checkoutConfig.isTimeslotenable === true){
                    self.canVisibleTimeBlock(true);
                    getStoreTimeAction(dateVal, storeVal).done(
                        function (response) {
                            self.storeTimeSloteObj(response);
                        }
                    );
                } else {
                    self.canVisibleTimeBlock(false);
                }
            }
        });
    }
);
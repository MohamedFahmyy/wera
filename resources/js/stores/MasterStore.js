import { defineStore } from "pinia";

export const useMaster = defineStore("masterStore", {
    state: () => ({
        locale: "en",
        langDirection: "ltr",
        defaultLocale: "en",
        logo: null,
        darkLogo: null,
        currency: {
            symbol: "$",
            position: "prefix",
            name: "USD",
        },
        defaultCurrency: "USD",
        selectedCurrency: null,
        currencies: [],
        cashOnDelivery: false,
        onlinePayment: false,
        appName: "",
        showDownloadApp: false,
        playStoreLink: null,
        appStoreLink: null,
        multiVendor: true,
        paymentGateways: [],
        mobile: null,
        showFooter: true,
        address: null,
        footerText: null,
        footerDescription: null,
        footerLogo: null,
        footerQr: null,
        footerPaymentImg: null,
        footerBgImage: null,
        socialLinks: [],
        basketCanvas: false,
        search: null,
        // true while the search comes from typing in the box (not Enter / a link): not logged in reports.
        searchIsLive: false,
        categories: [],
        themeColors: {
            primary: null,
            primary50: null,
            primary100: null,
            primary200: null,
            primary300: null,
            primary400: null,
            primary500: null,
            primary600: null,
            primary700: null,
            primary800: null,
            primary900: null,
            primary950: null,
        },
        pusher_app_key: null,
        pusher_app_cluster: null,
        app_environment: "local",
        register_otp_verify: false,
        register_otp_type: null,
        forgot_otp_type: null,
        languages: [],
        socialAuths: [],
        phoneRequired: true,
        phoneMinLength: 9,
        phoneMaxLength: 16,
        orderPlaceAccountVerify: false,
        menus: [],
        footers: [],
        showProductStock: false,
        showAddressMap: true,
        baseUrl: null,
        preOrder: false,
        preOrderPolicy: "",
        preOrderRefundPolicy: "",
    }),

    getters: {
        getPosition: (state) => {
            return state.position;
        },

        getPlayStoreLink: (state) => {
            return state.playStoreLink;
        },

        getAppStoreLink: (state) => {
            return state.appStoreLink;
        },
        getMultiVendor: (state) => {
            return state.multiVendor;
        },
    },

    actions: {
        fetchCategories() {
            return axios.get("/categories").then((response) => {
                this.categories = response.data.data.categories;
            });
        },
        fetchData() {
            axios.get("/master").then((response) => {
                const data = response.data.data;
                this.currency = data.currency;
                this.currencies = data.currencies;
                this.position = data.currency.position;
                this.cashOnDelivery = data.cash_on_delivery;
                this.onlinePayment = data.online_payment;
                this.appName = data.app_name;
                this.playStoreLink = data.google_playstore_link;
                this.appStoreLink = data.app_store_link;
                this.multiVendor = data.multi_vendor;
                this.mobile = data.mobile;
                this.showFooter = data.web_show_footer;
                this.address = data.address;
                this.paymentGateways = data.payment_gateways;
                this.footerText = data.web_footer_text;
                this.footerDescription = data.web_footer_description;
                this.footerLogo = data.web_footer_logo;
                this.darkLogo = data.web_dark_logo;
                this.footerQr = data.footer_qr;
                this.footerPaymentImg = data.footer_payment_img;
                this.footerBgImage = data.footer_bg_image;
                this.logo = data.web_logo;
                this.socialLinks = data.social_links;
                this.themeColors = data.theme_colors;
                this.pusher_app_key = data.pusher_app_key;
                this.pusher_app_cluster = data.pusher_app_cluster;
                this.app_environment = data.app_environment;
                this.showDownloadApp = data.show_download_app;
                this.register_otp_verify = data.register_otp_verify;
                this.register_otp_type = data.register_otp_type;
                this.forgot_otp_type = data.forgot_otp_type;
                this.languages = data.languages;
                this.socialAuths = data.social_auths;
                this.phoneRequired = data.phone_required;
                this.phoneMinLength = data.phone_min_length;
                this.phoneMaxLength = data.phone_max_length;
                this.orderPlaceAccountVerify = data.order_place_account_verify;
                this.menus = data.menus;
                this.footers = data.footers;
                this.showProductStock = data.show_product_stock;
                this.showAddressMap = data.show_address_map ?? true;
                this.baseUrl = data.baseUrl;
                this.preOrder = data.preOrder ?? false;
                this.preOrderPolicy = data.preOrderPolicy ?? "";
                this.preOrderRefundPolicy = data.preOrderRefundPolicy ?? "";

                // Compare ignoring case ("En" vs "en" made every first visit reload into the wrong language).
                const sameLang = (a, b) => String(a ?? '').toLowerCase() === String(b ?? '').toLowerCase();

                // Browsers that already saved "En" get the list's own spelling back.
                const savedLanguage = this.languages.find((language) => sameLang(language.name, this.locale));
                if (savedLanguage && savedLanguage.name !== this.locale) {
                    this.locale = savedLanguage.name;
                }
                if (!sameLang(this.defaultLocale, data.app_locale)) {
                    const defaultLanguage = this.languages.find(
                        (language) => sameLang(language.name, data.app_locale)
                    );
                    this.locale = defaultLanguage?.name ?? data.app_locale;
                    this.defaultLocale = this.locale;
                    if (defaultLanguage) {
                        this.langDirection = defaultLanguage.direction ?? "ltr";
                    }
                    window.location.reload();
                }

                const defaultCurrency = this.currencies.find(
                    (currency) => currency.is_default == true
                );
                if (this.defaultCurrency != this.currency.name) {
                    this.defaultCurrency = this.currency.name;
                    this.setSelectedCurrency(defaultCurrency);
                } else if (!this.selectedCurrency) {
                    this.setSelectedCurrency(defaultCurrency ?? null);
                }
            });
        },
        setSelectedCurrency(defaultCurrency = null) {
            if (defaultCurrency) {
                this.selectedCurrency = defaultCurrency;
            } else {
                this.selectedCurrency.name = this.currency?.name ?? "USD";
                this.selectedCurrency.symbol = this.currency?.symbol ?? "$";
                this.selectedCurrency.rate = this.currency?.rate ?? 1;
            }
        },

        showCurrency(amount) {
            const currentRateFromDefault =
                this.selectedCurrency?.rate_from_default ?? 1;

            amount = parseFloat(amount * currentRateFromDefault).toFixed(2);

            if (this.currency.position == "prefix") {
                return (this.selectedCurrency?.symbol ?? "$") + amount;
            }
            return amount + (this.selectedCurrency?.symbol ?? "$");
        },
    },

    persist: {
        // The search term lives in the URL (?search=); a stale one must not come back after a refresh.
        afterRestore: (ctx) => {
            ctx.store.search = null;
            ctx.store.searchIsLive = false;
        },
    },
});

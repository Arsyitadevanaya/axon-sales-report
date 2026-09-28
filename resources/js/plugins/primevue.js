import PrimeVue from 'primevue/config';
import ToastService from 'primevue/toastservice';
import ConfirmationService from 'primevue/confirmationservice';

export default {
    install(app) {
        app.use(PrimeVue, {
            unstyled: true,
        });
        app.use(ToastService);
        app.use(ConfirmationService);
    },
};

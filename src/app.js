import { createApp } from "vue";
import App from "./App.vue";

import PrimeVue from "primevue/config";
import Lara from '@primevue/themes/lara';

import BlockUI from 'primevue/blockui';
import ProgressSpinner from 'primevue/progressspinner';
import Dialog from 'primevue/dialog';
import Toast from 'primevue/toast';
import ToastService from 'primevue/toastservice';
import Select from 'primevue/select';

import Tooltip from 'primevue/tooltip';

const app = createApp(App);

app.use(ToastService);
app.use(PrimeVue, {
    theme: {
        preset: Lara
    }
});

app.directive('tooltip', Tooltip);

app.component("BlockUI", BlockUI);
app.component("ProgressSpinner", ProgressSpinner);
app.component("Dialog", Dialog);
app.component("Toast", Toast);
app.component("Select", Select);

app.mount("#ORCA_QR_CONTACTS");
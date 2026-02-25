<script setup>
import {onBeforeMount, onBeforeUnmount, ref, computed, watch} from "vue";
import {isEmpty, isNotEmpty} from '@primeuix/utils/object';
import {useToast} from 'primevue/usetoast';
import Dialog from 'primevue/dialog';

const toast = useToast();
const showToast = (type, summary, detail) => {
    toast.add({
        severity: type,
        summary: summary,
        detail: detail,
        life: 3000
    });
};

const debug = ref();
const config = ref();
const attributes = ref();

const fields = ref();
const dateFields = ref();
const bypassDateField = ref(false);

const templates = ref();
const qrcodes = ref();
const isModified = ref(false);

const isPreviewDialogVisible = ref(false);
const previewFieldData = ref();
const previewImageData = ref()

const blockTimer = ref(Date.now());
const isLoading = ref(false);

const toggleIcon = (v) => {
    if (v === true) {
        return 'fas fa-toggle-on text-success';
    }
    return 'fas fa-toggle-off text-dark';
};
const toggleConfigOption = (f) => {
    config.value['attrs'][f]['enabled'] = !config.value['attrs'][f]['enabled'];
    if (!config.value['attrs'][f]['enabled']) {
        config.value['attrs'][f]['field'] = null;
    }
};

watch(config, async (newVal, oldVal) => {
    if (!isLoading.value) {
        isModified.value = true;
    }
}, { deep: true });

const loadPreview = () => {
    previewImageData.value = null;
    previewFieldData.value = {};
    for (const [k, v] of Object.entries(config.value.attrs)) {
        if (v['enabled']) {
            previewFieldData.value[v['field']] = null;
        }
    }
    isPreviewDialogVisible.value = true;
};

const doTest = () => {
    isLoading.value = true;
    OrcaQrContacts().jsmo.ajax('do-test', { data: previewFieldData.value ?? {}, attrs: config.value.attrs ?? {} })
        .then(function(response) {
            previewImageData.value = response;
        })
        .catch(function(err) {
            debug.value = err;
        })
        .finally(async () => {
            await setLoading(false);
        });
};

const doRun = () => {
    qrcodes.value = null;
    debug.value = null;
    isLoading.value = true;
    OrcaQrContacts().jsmo.ajax('do-run', {})
        .then(function(response) {
            qrcodes.value = response;
        })
        .catch(function(err) {
            debug.value = err;
        })
        .finally(async () => {
            await setLoading(false);
        });
};

const download = () => {
    let url = new URL(OrcaQrContacts().jsmo.getUrl('download'));
    if (bypassDateField.value === true) {
        url.searchParams.set('bypass', '1');
    }
    window.open(url, '_blank');
};

const configErrors = computed(() => {
    const errors = [];
    if (isNotEmpty(config.value?.attrs)) {
        // Iterate over each [key, value] pair
        for (const [k, v] of Object.entries(config.value.attrs)) {
            if (attributes.value[k]['required'] && !v['enabled']) {
                errors.push(`${attributes.value[k]['label']} is required`);
            }
            if (v['enabled'] && isEmpty(v['field'])) {
                errors.push(`<strong>${attributes.value[k]['label']}</strong> is enabled, but no field is selected`);
            }
        }
    }
    return errors;
});

const canRunImage = computed(() => {
    return isEmpty(configErrors.value)
});

const canRunFile = computed(() => {
    return isEmpty(configErrors.value)
        && isNotEmpty(config.value)
        && isNotEmpty(config.value['label_template'])
});

const canSave = computed(() => {
    return isEmpty(configErrors.value)
        && isModified.value
});

const saveButtonText = computed(() => {
    return OrcaQrContacts().cmdKey + '+S';
});

const saveModuleConfig = () => {
    if (!canSave.value) return;
    isLoading.value = true;
    OrcaQrContacts().jsmo.ajax('save-module-config', config.value)
        .then(response => {
            // look for possible errors during save result
            if (isNotEmpty(response.errors)) {
                if (Array.isArray(response.errors)) {
                    console.log(...response.errors);
                } else {
                    console.log(response.errors);
                }
            } else {
                // success
                showToast(
                    'success',
                    'Success',
                    'Module Configuration Saved!'
                );
                isModified.value = false;
            }
        })
        .catch(err => {
            debug.value = err;
        })
        .finally(() => {
            isLoading.value = false;
        });
}

const setLoading = async (x) => {
    if (x !== isLoading.value) {
        const elapsed = Date.now() - blockTimer.value;
        const minDuration = 300;
        if (elapsed < minDuration) {
            await new Promise(resolve => setTimeout(resolve, minDuration - elapsed));
        }
    }
    blockTimer.value = Date.now();
    isLoading.value = x;
}

const init = async () => {
    await setLoading(true);
    debug.value = null;
    OrcaQrContacts().jsmo.ajax('initialize-dashboard', {})
        .then(function(response) {
            config.value = response?.config ?? {};
            attributes.value = response?.attributes ?? {};
            fields.value = response?.fields ?? [];
            dateFields.value = response?.date_fields ?? [];
            templates.value = response?.templates ?? {};
            debug.value = bypassDateField.value;
        })
        .catch(function(err) {
            debug.value = err;
        })
        .finally(async () => {
            await setLoading(false);
        });
}

const onPreviewHidden = () => {
    // reset any dialog data
    previewImageData.value = null;
    previewFieldData.value = {};
}
const onKeyDown = (event) => {
    if (event.key === 's' && (event.ctrlKey || event.metaKey)) {
        event.preventDefault();
        saveModuleConfig();
    }
};
onBeforeMount(async () => {
    await init();
    // event handler for global saves
    document.addEventListener('keydown', onKeyDown);
});
onBeforeUnmount(() => {
    // event handler for global saves
    document.removeEventListener('keydown', onKeyDown);
})
</script>

<template>
    <div class="projhdr">
        <i class="fa-solid fa-qrcode">&ZeroWidthSpace;</i>&nbsp;Orca QR Contact Labels
    </div>
    <Toast />
    <BlockUI :blocked="isLoading">
        <template v-if="isNotEmpty(config)">
            <div class="card module-config" :class="{ modified: isModified }">
                <div class="card-body">
                    <template v-if="isNotEmpty(templates)">
                        <h4 class="mb-2 pb-1 border-dark border-bottom border-3">
                            <span>1. Select a Label Template</span>
                        </h4>
                        <div class="lead fs-6 vstack gap-2 mb-2">
                            <div>To render these QR codes to PDF, you must select a label template.</div>
                            <div>We currently only support 3 label templates, as they were what we had access to at the time. All options should be readily available through online shopping platforms like Amazon.</div>
                            <select class="form-select" v-model="config['label_template']">
                                <option :value="null">--</option>
                                <option v-for="(tv, tk) in templates" :value="tk">{{ tv }}</option>
                            </select>
                            <div class="border-start border-3 border-info p-2 bg-info-subtle small">Unfortunately, due to the nuances of PDF printing, and the lack of having physical label stock on-hand for other templates, we won't be able to easily add more templates in the future.  If you're so inclined, you may review our implementation code and replicate the process if there's a specific template you want to use.</div>
                        </div>
                    </template>
                    <template v-if="isNotEmpty(attributes)">
                        <h4 class="mt-3 mb-2 pb-1 border-dark border-bottom border-3">
                            <span>2. Build your Contact Information</span>
                        </h4>
                        <div class="lead fs-6 vstack gap-2 mb-2">
                            <div>These configurations define the information that will be encoded into the QR Code for creating the Contact entry.</div>
                            <div>Only the following field types are supported and shown for selection in the dropdowns below:</div>
                            <ul class="mb-0 small">
                                <li>Text Box</li>
                                <li>Multiple Choice (select/radio)</li>
                                <li>Calculated Field</li>
                                <li>Dynamic SQL</li>
                            </ul>
                            <small class="border-start border-3 border-info p-2 bg-info-subtle"><span class="fw-bold">NOTE:</span> Only the first attribute is required - all the rest are optional.</small>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover align-middle mb-0">
                                <thead class="table-dark">
                                <tr>
                                    <th>Configuration Name</th>
                                    <th class="text-center">Enabled</th>
                                    <th>REDCap Field</th>
                                </tr>
                                </thead>
                                <tbody>
                                <!-- FIELDS -->
                                <tr v-for="(v, k) in attributes" :key="k">
                                    <td>{{ v['label'] }}<span v-if="v['required']" class="text-danger fw-bold">*</span></td>
                                    <td class="p-0">
                                        <button class="fs-3 btn m-0 border-0 rounded-0 w-100" type="button" @click="toggleConfigOption(k)" :data-config-name="k" :disabled="v['required']">
                                            <i :class="toggleIcon(config['attrs'][k]['enabled'])"></i>
                                        </button>
                                    </td>
                                    <td>
                                        <Select v-model="config['attrs'][k]['field']" :options="fields"
                                                :disabled="!config['attrs'][k]['enabled']"
                                                optionLabel="element_label" optionValue="field_name"
                                                filter :filterFields="['field_name', 'element_label']"
                                                fluid placeholder="Select a Field">
                                            <template #option="slotProps">
                                                <div class="vstack gap-1">
                                                    <div class="small text-muted font-monospace">[<span class="text-danger">{{ slotProps.option.field_name }}</span>]</div>
                                                    <strong>{{ slotProps.option.element_label }}</strong>
                                                </div>
                                            </template>
                                        </Select>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                            <div class="text-danger mt-1">* Required Field</div>
                        </div>
                    </template>
                    <template v-if="isNotEmpty(dateFields)">
                        <h4 class="mt-3 mb-2 pb-1 border-dark border-bottom border-3">
                            <span>3. (Optional) Filter Records By Date Field</span>
                        </h4>
                        <div class="lead fs-6 vstack gap-2 mb-2">
                            <div>Every time the <small class="bg-danger text-light px-2 py-1 rounded-2"><i class="far fa-file-pdf">&ZeroWidthSpace;</i>&nbsp;Download PDF</small> action is taken, records will only be included if the selected date field is blank.</div>
                            <div>When the process is complete, the current Date/Time will be saved to that field.</div>
                            <small class="border-start border-3 border-warning p-2 bg-warning-subtle">
                                <span class="fw-bold">CAUTION:</span> Be certain the selected field is used <span class="fw-bold">exclusively</span> for this purpose and nothing else!
                            </small>
                            <small class="border-start border-3 border-info p-2 bg-info-subtle">
                                <span class="fw-bold">NOTE:</span> If you need to re-process one or more records, simply delete the saved value(s) for that field.
                            </small>
                            <Select v-model="config['date_field']" :options="dateFields" showClear
                                    filter optionLabel="element_label" optionValue="field_name"
                                    placeholder="Select a Date/Time Field"
                            >
                                <template #option="slotProps">
                                    <div class="vstack gap-1">
                                        <div class="small text-muted font-monospace">[<span class="text-danger">{{ slotProps.option.field_name }}</span>]</div>
                                        <strong>{{ slotProps.option.element_label }}</strong>
                                    </div>
                                </template>
                            </Select>
                        </div>
                    </template>
                    <div class="alert alert-danger fs-6 mt-3" v-if="isNotEmpty(configErrors)">
                        <div class="fw-bold fs-5">Configuration Errors Exist!</div>
                        <hr class="my-2" />
                        <div>You will be unable to save or take other actions until the following errors are resolved:</div>
                        <ul class="mb-0 mt-2">
                            <li v-for="e in configErrors" v-html="e"></li>
                        </ul>
                    </div>
                    <button class="btn btn-primary mt-3" @click="saveModuleConfig" :disabled="!canSave">
                        <i class="fas fa-save">&nbsp;</i>Save (<span class="small font-monospace">{{ saveButtonText }}</span>)
                    </button>
                </div>
            </div>
            <div class="container-fluid mt-4 px-0">
                <div class="row row-cols-1 row-cols-xl-3 g-4">
                    <div class="col">
                        <div class="well bg-info-subtle border-info d-flex flex-column gap-3 mb-0 h-100">
                            <h5 class="pb-1 border-dark border-bottom border-3">
                                <i class="fas fa-vial-circle-check">&ZeroWidthSpace;</i>&nbsp;<span>Preview QR Code</span>
                            </h5>
                            <div class="lead">Build a QR Code using the selected fields and some test data.</div>
                            <button class="btn btn-info w-100 mt-auto" @click="loadPreview" :disabled="isNotEmpty(configErrors)">
                                <i class="fas fa-vial-circle-check">&ZeroWidthSpace;</i>&nbsp;Preview
                            </button>
                        </div>
                    </div>
    <!--                <div class="col">-->
    <!--                    <div class="well bg-primary-subtle border-primary d-flex flex-column gap-3 mb-0 h-100">-->
    <!--                        <h5 class="pb-1 border-dark border-bottom border-3">-->
    <!--                            <i class="far fa-images">&ZeroWidthSpace;</i>&nbsp;<span>Generate Images</span>-->
    <!--                        </h5>-->
    <!--                        <div class="lead">Output QR Code images directly to the browser, using the current configuration.</div>-->
    <!--                        <div class="border-start border-3 border-primary p-2 fs-6">-->
    <!--                            <span class="fw-bold">NOTE:</span>&nbsp;This uses the <strong class="text-primary">saved</strong> configuration values, so be sure to save first!-->
    <!--                        </div>-->
    <!--                        <button class="btn btn-primary w-100 mt-auto" @click="doRun()" :disabled="!canRunImage">-->
    <!--                            <i class="far fa-images">&ZeroWidthSpace;</i>&nbsp;Generate Images-->
    <!--                        </button>-->
    <!--                    </div>-->
    <!--                </div>-->
                    <div class="col">
                        <div class="well bg-danger-subtle border-danger d-flex flex-column gap-3 mb-0 h-100">
                            <h5 class="pb-1 border-dark border-bottom border-3">
                                <i class="far fa-file-pdf">&ZeroWidthSpace;</i>&nbsp;<span>Download PDF</span>
                            </h5>
                            <div class="border-start border-3 border-danger p-2 fs-6">
                                <span class="fw-bold">NOTE:</span>&nbsp;This uses the <strong class="text-danger">saved</strong> configuration values, so be sure to save first!
                            </div>
                            <div class="lead">Output QR Code images to PDF, using the selected fields and label template.</div>
                            <div class="lead">Requires a Label Template to be selected.</div>
                            <div v-if="isNotEmpty(config['date_field'])" class="form-check fs-5 fst-italic text-muted">
                                <input class="form-check-input" type="checkbox" id="checkDefault" v-model="bypassDateField" />
                                <label class="form-check-label" for="checkDefault">Bypass Date Filter&nbsp;<i class="fas fa-info-circle text-primary" v-tooltip="'Checking this box will ignore any date field filter logic and render QR Codes for ALL RECORDS in the project!'"></i></label>
                            </div>
                            <button class="btn btn-danger w-100 mt-auto" @click="download" :disabled="!canRunFile">
                                <i class="far fa-file-pdf">&ZeroWidthSpace;</i>&nbsp;Download PDF
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
        <div v-if="qrcodes" class="container-fluid px-0 mt-4">
            <div class="row row-cols-3 g-4">
                <div v-for="v in qrcodes" class="col">
                    <div class="card">
                        <div class="card-header">
                            <img :src="v['qr']" class="w-100" alt="QR Code Preview"/>
                        </div>
<!--                        <div class="card-body">-->
<!--                            <pre>{{v['data']}}</pre>-->
<!--                        </div>-->
                    </div>
                </div>
            </div>
        </div>
        <pre v-if="debug" class="mt-3">{{ debug }}</pre>
        <Dialog modal v-model:visible="isPreviewDialogVisible" header="Preview Window" :style="{ width: '60rem' }" position="center" class="bg-light"
                :draggable="false" @after-hide="onPreviewHidden" @show="onPreviewShown">
            <div class="container-fluid px-0">
                <div class="row">
                    <div class="col-6">
                        <div class="vstack gap-2">
                            <template v-for="(v, k) in attributes">
                                <div v-if="config['attrs'][k]['enabled']">
                                    <div class="label">{{ v['label'] }}</div>
                                    <input class="form-control" v-model="previewFieldData[config['attrs'][k]['field']]" />
                                </div>
                            </template>
                            <div class="mt-3 d-flex gap-2">
                                <button type="button" class="btn btn-primary flex-grow-1" @click="doTest">
                                    <i class="fa-solid fa-qrcode"></i>&nbsp;Generate
                                </button>
                                <button type="button" class="btn btn-outline-danger" @click="isPreviewDialogVisible = false">
                                    <i class="fa-solid fa-ban"></i>&nbsp;Cancel
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="w-100 h-100 rounded-3 bg-dark-subtle position-relative p-3" style="min-height: 25rem;">
                            <div v-if="isEmpty(previewImageData)"
                                class="text-light text-center fw-bold position-absolute bottom-50 start-50"
                                 style="transform: rotate(-25deg) translate(-70%, 20%) !important; font-size: 8rem;">
                                <i class="fas fa-qrcode">&ZeroWidthSpace;</i>
                            </div>
                            <div v-else>
                                <img :src="previewImageData" class="w-100" alt="QR Code Preview"/>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </Dialog>
        <Toast position="top-right" />
        <ProgressSpinner v-show="isLoading" class="overlay"/>
    </BlockUI>
</template>

<style lang="scss">
.overlay {
    position: fixed !important;
    top: calc(50% - 50px);
    left: calc(50% - 50px);
    z-index: 100; /* this seems to work for me but may need to be higher*/
}
.module-config.card {
    background-color: var(--bs-light);
}
.module-config.card.modified {
    background-color: var(--bs-warning-bg-subtle);
}
.btn.btn-outline-primary {
    text-decoration: none;
    color: var(--bs-primary);
}
.btn.btn-outline-primary:hover {
    color: var(--bs-light);
}
.form-check-input:checked {
    background-color: var(--bs-danger);
    border-color: var(--bs-danger);
}
</style>
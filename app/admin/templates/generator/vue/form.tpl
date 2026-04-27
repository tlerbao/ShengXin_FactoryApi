<script lang="ts" setup>
import type { {{moduleName}} } from '@vben/api';

import { computed, ref } from 'vue';

import { create{{className}}Api, update{{className}}Api } from '@vben/api';
import { useVbenModal } from '@vben/common-ui';

import { ElMessage } from 'element-plus';

import { useVbenForm } from '#/adapter/form';

import { useSchema } from '../data';

const emit = defineEmits(['success']);
const formData = ref<{{moduleName}}.{{className}}>();
const getTitle = computed(() => {
  return formData.value?.id ? `编辑{{tableComment}}` : `新增{{tableComment}}`;
});

const [Form, formApi] = useVbenForm({
  layout: 'vertical',
  schema: useSchema(),
  showDefaultActions: false,
});

const [Modal, modalApi] = useVbenModal({
  onConfirm: handleConfirm,
  onOpenChange(isOpen) {
    if (!isOpen) return;
    const data = modalApi.getData<{{moduleName}}.{{className}}>();
    formData.value = data;
    formApi.setValues(formData.value);
  },
});

async function handleConfirm() {
  const { valid } = await formApi.validate();
  if (valid) {
    modalApi.lock();
    const data = await formApi.getValues();
    try {
      await (formData.value?.id ? update{{className}}Api({ id: formData.value.id, ...data }) : create{{className}}Api(data));
      ElMessage.success(`${getTitle.value}成功`);
      modalApi.close();
      emit('success');
    } finally {
      modalApi.lock(false);
    }
  }
}
</script>

<template>
  <Modal :title="getTitle">
    <Form class="mx-4" />
  </Modal>
</template>
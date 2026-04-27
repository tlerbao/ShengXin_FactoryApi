<script lang="ts" setup>
import type { {{moduleName}} } from '@vben/api';

import type { OnActionClickParams, VxeTableGridOptions } from '#/adapter/vxe-table';

import { delete{{className}}Api, get{{className}}ListApi, update{{className}}Api } from '@vben/api';
import { Page, useVbenModal } from '@vben/common-ui';
import { Plus } from '@vben/icons';

import { ElButton } from 'element-plus';

import { useVbenVxeGrid, vxeCheckboxChecked } from '#/adapter/vxe-table';
import { useHandleData } from '#/composables/useHandleData';

import { useColumns } from './data';
import Form from './modules/form.vue';

const [FormModal, formModalApi] = useVbenModal({
  connectedComponent: Form,
  destroyOnClose: true,
});

/**
 * 操作按钮点击事件
 */
function onActionClick({ code, row }: OnActionClickParams<{{moduleName}}.{{className}}>) {
  const actions: Record<string, () => void> = {
    edit: () => open(row),
    delete: () => onDelete(row),
  };

  actions[code]?.();
}

/**
 * 打开表单
 */
function open(row: Partial<{{moduleName}}.{{className}}> = {}) {
  formModalApi.setData(row).open();
}

/**
 * 删除{{tableComment}}
 */
async function onDelete(row: {{moduleName}}.{{className}}) {
  await useHandleData(delete{{className}}Api, row.id, '删除');
  refreshGrid();
}

/**
 * 切换状态
 */
function onStatusChange(newStatus: number, row: {{moduleName}}.{{className}}) {
  return useHandleData(update{{className}}Api, { id: row.id, data: { status: newStatus } }, '切换状态');
}

function onBatchDelete() {
  console.warn('onBatchDelete', gridApi.grid.getCheckboxRecords());
}

/**
 * 刷新表格
 */
function refreshGrid() {
  gridApi.query();
}

const [Grid, gridApi] = useVbenVxeGrid({
  gridOptions: {
    columns: useColumns(onActionClick, onStatusChange),
    proxyConfig: {
      ajax: {
        query: async ({ page, sort }) => {
          return await get{{className}}ListApi({
            page: page.currentPage,
            limit: page.pageSize,
            sortField: sort.field,
            sortOrder: sort.order,
          });
        },
      },
    },
    showOverflow: false,
  } as VxeTableGridOptions,
});
</script>

<template>
  <Page auto-content-height>
    <FormModal @success="refreshGrid" />
    <Grid table-title="{{tableComment}}列表">
      <template #toolbar-tools>
        <ElButton type="primary" @click="open">
          <Plus class="size-5" />
          新增{{tableComment}}
        </ElButton>
        <ElButton type="danger" :disabled="!vxeCheckboxChecked(gridApi)" @click="onBatchDelete">
          <span class="icon-[mdi--trash-can-outline] size-5"></span>
          批量删除
        </ElButton>
      </template>
    </Grid>
  </Page>
</template>
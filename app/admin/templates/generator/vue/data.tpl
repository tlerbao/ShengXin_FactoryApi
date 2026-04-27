import type { {{moduleName}} } from '@vben/api';
import type { VxeTableGridOptions } from '@vben/plugins/vxe-table';

import type { VbenFormSchema } from '#/adapter/form';
import type { OnActionClickFn } from '#/adapter/vxe-table';

import { z } from '#/adapter/form';

/**
 * 获取编辑表单的字段配置
 */
export function useSchema(): VbenFormSchema[] {
  return [
{{formFields}}
  ];
}

/**
 * 获取表格列配置
 */
export function useColumns<T = {{moduleName}}.{{className}}>(
  onActionClick?: OnActionClickFn<T>,
  onStatusChange?: (newStatus: any, row: T) => PromiseLike<any>,
): VxeTableGridOptions['columns'] {
  return [
    { type: 'checkbox', width: 60 },
{{listColumns}}
    {
      align: 'center',
      cellRender: {
        attrs: {
          nameField: '{{nameField}}',
          nameTitle: '{{tableComment}}',
          onClick: onActionClick,
        },
        name: 'CellOperation',
        options: ['edit', 'delete'],
      },
      field: 'operation',
      fixed: 'right',
      headerAlign: 'center',
      showOverflow: false,
      title: '操作',
      width: 200,
    },
  ];
}
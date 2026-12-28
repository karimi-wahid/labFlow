import type { PatientDuplicateWarning } from './patient';

export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};

export type FlashData = {
    toast?: FlashToast | null;
    duplicate_warning?: PatientDuplicateWarning | null;
};

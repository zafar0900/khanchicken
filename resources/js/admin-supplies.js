import { initRecordPage } from './admin/record-page';

const fields = ['driver_name', 'supply_rate', 'supply_weight', 'farmer_name', 'farmer_rate'];

initRecordPage({
    titles: { add: 'Add new supply', edit: 'Edit supply' },
    submitLabels: { add: 'Save supply', edit: 'Update supply' },
    subtitle: (supply) => supply
        ? `Supply from ${supply.label}.`
        : "Today's date is filled in, change it if the supply came on another day.",
    fill: (form, supply) => {
        form.elements.supply_date.value = supply.date;
        fields.forEach((field) => {
            form.elements[field].value = supply[field];
        });
    },
    deleteLabel: (supply) => `Supply from ${supply.label}`,
});

import { initRecordPage } from './admin/record-page';

initRecordPage({
    titles: { add: 'Add customer', edit: 'Edit customer' },
    submitLabels: { add: 'Save customer', edit: 'Update customer' },
    subtitle: (customer) => customer
        ? `Customer ID ${customer.code}. The login email stays the same.`
        : 'Customer ID, email and an 8 digit password are created automatically.',
    fill: (form, customer) => {
        form.elements.name.value = customer.name;
        form.elements.phone.value = customer.phone;
        form.elements.remaining_payment.value = customer.remaining;
        form.elements.less_amount.value = customer.less;
    },
    deleteLabel: (customer) => `${customer.name} (${customer.code})`,
});

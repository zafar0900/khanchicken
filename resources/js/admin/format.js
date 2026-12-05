// Same output as App\Support\Format so numbers read the same on every page
const rupees = new Intl.NumberFormat('en-IN', { maximumFractionDigits: 0 });
const decimals = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });

export const money = (value) => `Rs ${rupees.format(Math.round(value))}`;

export function weight(kg) {
    return kg >= 10000 ? `${decimals.format(kg / 1000)} Ton` : `${decimals.format(kg)} kg`;
}

// Short axis labels in lakh and crore
export function shortMoney(value) {
    if (value >= 10_000_000) return `Rs ${+(value / 10_000_000).toFixed(1)}Cr`;
    if (value >= 100_000) return `Rs ${+(value / 100_000).toFixed(1)}L`;
    if (value >= 1_000) return `Rs ${+(value / 1_000).toFixed(1)}k`;
    return `Rs ${value}`;
}

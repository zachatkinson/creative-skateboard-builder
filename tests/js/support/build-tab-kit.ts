// The admin kit's mount, which the Build tab's script starts first as the page loads; the kit's own tests mount it for real.
export const kits = { mounted: 0 };

export const draw = {
	mountAll: () => {
		kits.mounted++;
		return [];
	},
};

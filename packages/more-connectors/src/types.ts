export type CustomProvider = {
	name: string;
	slug: string;
	base_url: string;
	api_key_url?: string;
	logo_url?: string;
	authentication?: {
		setting_name?: string;
	};
	preferred_models?: {
		text_generation?: string[];
		image_generation?: string[];
	};
	preferred_model?: string;
};

export type ProviderDraft = {
	name: string;
	slug: string;
	base_url: string;
	api_key_url: string;
	api_key?: string;
	preferred_models?: {
		text_generation?: string[];
		image_generation?: string[];
	};
};

export type PresetProvider = {
	slug: string;
	name: string;
	description: string;
	logo: string;
	is_active: boolean;
	api_key_url?: string;
	base_url?: string;
	capabilities?: string[];
};

export type ProvidersResponse = {
	presetProviders: PresetProvider[];
	customProviders: CustomProvider[];
};

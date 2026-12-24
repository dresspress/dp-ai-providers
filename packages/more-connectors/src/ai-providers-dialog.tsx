import {
	Notice,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { chevronLeft, pencil, plus, trash, plugins } from '@wordpress/icons';
import { Button, Drawer, EmptyState, IconButton, Stack, Tabs, Text } from '@wordpress/ui';
import { useSelect, useDispatch } from '@wordpress/data';
import { CustomProvider, ProviderDraft } from './types';
import { getPresetProvidersFromModule } from './preset-loader';
import { DefaultConnectorLogo } from './default-connector-logo';
import { ProviderModelsControl } from './provider-models-control';
import { registerConnector, unregisterConnector } from './core-bindings';
import { PresetConnectorCard } from './preset-connector-card';
import { CustomConnectorCard } from './custom-connector-card';

const PRESET_PROVIDERS = getPresetProvidersFromModule();

const emptyDraft: ProviderDraft = {
	name: '',
	slug: '',
	base_url: '',
	api_key_url: '',
};

export const AiProvidersDialog = ( {
	open,
	onOpenChange,
}: {
	open: boolean;
	onOpenChange: ( value: boolean ) => void;
} ) => {
	const { siteSettings } = useSelect( ( select ) => {
		const coreSelect = select( 'core' );
		return {
			siteSettings: coreSelect.getEntityRecord( 'root', 'site' ) as any,
		};
	} );

	const { saveEntityRecord } = useDispatch( 'core' ) as any;

	const customProvidersRaw = siteSettings?.dp_ai_custom_providers;

	let customProvidersOption: any[] = [];
	if ( typeof customProvidersRaw === 'string' ) {
		try {
			customProvidersOption = JSON.parse( customProvidersRaw );
		} catch {}
	} else if ( Array.isArray( customProvidersRaw ) ) {
		customProvidersOption = customProvidersRaw;
	}

	const providers = customProvidersOption || [];
	const [ draft, setDraft ] = useState< ProviderDraft >( emptyDraft );
	const [ editingSlug, setEditingSlug ] = useState< string | null >( null );

	const [ isSaving, setIsSaving ] = useState( false );
	const [ deletingSlug, setDeletingSlug ] = useState< string | null >( null );
	const [ togglingSlug, setTogglingSlug ] = useState< string | null >( null );

	const mappedPresetProviders = PRESET_PROVIDERS.map( ( p ) => ( {
		...p,
		is_active: !! siteSettings?.[ `dp_ai_provider_${ p.slug }_is_active` ],
	} ) ).sort( ( a, b ) => a.name.localeCompare( b.name ) );

	const [ customView, setCustomView ] = useState< 'list' | 'add' >( 'list' );

	const [ notice, setNotice ] = useState<{ type: 'error' | 'success'; message: string } | null>( null );
	const [ errors, setErrors ] = useState<Record<string, string>>({});

	const resetForm = () => {
		setDraft( emptyDraft );
		setEditingSlug( null );
		setErrors( {} );
		setNotice( null );
		setCustomView( 'list' );
	};

	useEffect( () => {
		if ( ! open ) {
			resetForm();
		}
	}, [ open ] );

	const beginEdit = ( provider: CustomProvider ) => {
		setErrors( {} );
		setNotice( null );
		setEditingSlug( provider.slug );
		setDraft( {
			name: provider.name,
			slug: provider.slug,
			base_url: provider.base_url,
			api_key_url: provider.api_key_url || '',
		} );

		setCustomView( 'add' );
	};

	const validateForm = () => {
		const newErrors: Record< string, string > = {};

		if ( ! draft.name.trim() ) {
			newErrors.name = __( 'Provider name is required.', 'dp-ai-providers' );
		}

		if ( draft.slug ) {
			const sanitized = draft.slug.toLowerCase().replace( /[^a-z0-9-_]/g, '-' );
			if ( sanitized !== draft.slug ) {
				newErrors.slug = __( 'Slug can only contain lowercase letters, numbers, hyphens, and underscores.', 'dp-ai-providers' );
			}
		}

		const urlPattern = /^(https?:\/\/)/i;

		if ( ! draft.base_url.trim() ) {
			newErrors.base_url = __( 'Base URL is required.', 'dp-ai-providers' );
		} else if ( ! urlPattern.test( draft.base_url ) ) {
			newErrors.base_url = __( 'Please enter a valid absolute URL starting with http:// or https://', 'dp-ai-providers' );
		}

		if ( draft.api_key_url && ! urlPattern.test( draft.api_key_url ) ) {
			newErrors.api_key_url = __( 'Please enter a valid absolute URL starting with http:// or https://', 'dp-ai-providers' );
		}

		setErrors( newErrors );
		return Object.keys( newErrors ).length === 0;
	};

	const handleSave = async () => {
		setNotice( null );
		if ( ! validateForm() ) {
			return;
		}

		setIsSaving( true );
		try {
			let newProviders = [ ...( customProvidersOption || [] ) ];
			const id = editingSlug
				? ( newProviders.find( ( p ) => p.slug === editingSlug )?.id ||
				  Math.random().toString( 36 ).substring( 2, 9 ) )
				: Math.random().toString( 36 ).substring( 2, 9 );

			const existingProvider = editingSlug
				? newProviders.find( ( p ) => p.slug === editingSlug )
				: null;

			const providerDataToStore = {
				name: draft.name,
				slug: draft.slug,
				base_url: draft.base_url,
				api_key_url: draft.api_key_url || '',
				id,
				preferred_models: existingProvider?.preferred_models || {
					text_generation: [],
					image_generation: [],
				},
			};

			if ( editingSlug ) {
				newProviders = newProviders.map( ( p ) =>
					p.slug === editingSlug ? providerDataToStore : p
				);
			} else {
				newProviders.push( providerDataToStore );
			}

			await saveEntityRecord( 'root', 'site', {
				dp_ai_custom_providers: newProviders,
			}, { throwOnError: true } );

			// Register the updated custom connector immediately (unregister old slug first if renamed).
			if ( editingSlug && editingSlug !== draft.slug ) {
				unregisterConnector( `dp-custom-${ editingSlug }` );
			}

			registerConnector( `dp-custom-${ draft.slug }`, {
				name: draft.name,
				description: __( 'Custom OpenAI-compatible provider.', 'dp-ai-providers' ),
				logo: <DefaultConnectorLogo />,
				authentication: {
					method: 'api_key',
					settingName: `connectors_ai_dp_custom_${ draft.slug.replace( /-/g, '_' ) }_api_key`
				},
				render: ( props: any ) => (
					<CustomConnectorCard { ...props } slug={ draft.slug } />
				)
			} );

			resetForm();

			const wpData = ( window as any ).wp?.data;
			if ( wpData ) {
				wpData.dispatch( 'core/notices' )?.createSuccessNotice(
					__( 'Provider saved successfully.', 'dp-ai-providers' ),
					{ type: 'snackbar' }
				);
			} else {
				setNotice( { type: 'success', message: __( 'Provider saved successfully.', 'dp-ai-providers' ) } );
			}
		} catch ( error: any ) {
			setNotice( { type: 'error', message: error.message || __( 'An error occurred while saving.', 'dp-ai-providers' ) } );
		} finally {
			setIsSaving( false );
		}
	};

	const executeDelete = async ( provider: CustomProvider ) => {
		setNotice( null );
		setDeletingSlug( provider.slug );
		try {
			const newProviders = ( customProvidersOption || [] ).filter( ( p ) => p.slug !== provider.slug );
			await saveEntityRecord( 'root', 'site', {
				dp_ai_custom_providers: newProviders,
			}, { throwOnError: true } );

			// Unregister the connector immediately after deletion.
			unregisterConnector( `dp-custom-${ provider.slug }` );

			const wpData = ( window as any ).wp?.data;
			if ( wpData ) {
				wpData.dispatch( 'core/notices' )?.createSuccessNotice(
					sprintf( __( '%s deleted.', 'dp-ai-providers' ), provider.name ),
					{ type: 'snackbar' }
				);
			}
		} catch ( error: any ) {
			setNotice( { type: 'error', message: error.message || __( 'An error occurred while deleting.', 'dp-ai-providers' ) } );
		} finally {
			setDeletingSlug( null );
		}
	};

	const handleTogglePreset = async ( slug: string ) => {
		setTogglingSlug( slug );
		try {
			const optionName = `dp_ai_provider_${ slug }_is_active`;
			const currentActive = !! siteSettings?.[ optionName ];
			const newActive = ! currentActive;

			await saveEntityRecord( 'root', 'site', {
				[ optionName ]: newActive,
			}, { throwOnError: true } );

			if ( newActive ) {
				registerConnector( slug, {
					render: ( props: any ) => (
						<PresetConnectorCard { ...props } slug={ slug } />
					)
				} );
			} else {
				unregisterConnector( slug );
			}
		} catch ( error: any ) {
			alert( error.message || __( 'An error occurred while toggling the preset.', 'dp-ai-providers' ) );
		} finally {
			setTogglingSlug( null );
		}
	};

	return (
		<Drawer.Root
			open={ open }
			onOpenChange={ onOpenChange }
			swipeDirection="right"
		>
			<Drawer.Popup
				size="large"
				className="dp-ai-drawer"
			>
				<Drawer.Header>
					<Drawer.Title>
						{ __( 'AI Providers', 'dp-ai-providers' ) }
					</Drawer.Title>
					<Drawer.CloseIconButton />
				</Drawer.Header>
				<Drawer.Content>
					<Tabs.Root defaultValue="preset">
						<Stack direction="column" style={ { margin: '0 calc(-1 * var(--wpds-dimension-padding-2xl, 24px))', padding: '0 var(--wpds-dimension-padding-2xl, 24px)', backgroundColor: 'var(--wpds-color-bg-surface-neutral-weak, #f4f4f4)' } }>
							<Tabs.List>
								<Tabs.Tab value="preset">
									{ __( 'Preset', 'dp-ai-providers' ) }
								</Tabs.Tab>
								<Tabs.Tab value="custom">
									{ __( 'Custom', 'dp-ai-providers' ) }
								</Tabs.Tab>
							</Tabs.List>
						</Stack>

						<Tabs.Panel value="preset">
							<Stack direction="column" gap="md" style={ { marginTop: '16px' } }>
								<Stack direction="column" gap="xs">
									<Text variant="heading-md" as="h3">
										{ __( 'Preset Providers', 'dp-ai-providers' ) }
									</Text>
									<Text variant="body-md">
										{ __( 'Enable or disable built-in AI providers.', 'dp-ai-providers' ) }
									</Text>
								</Stack>
								<Stack direction="column" gap="sm" role="list">
									{ mappedPresetProviders.map( ( preset ) => (
										<Stack direction="row"
											key={ preset.slug }
											gap="md"
											role="listitem"
											align="center"
										>
											{ preset.logo && (
												<img
													src={ preset.logo }
													alt=""
													width={ 40 }
													height={ 40 }
													style={ { flexShrink: 0 } }
												/>
											) }
											<Stack direction="column" style={ { flex: 1 } }>
												<strong>{ preset.name }</strong>
												<span style={ { color: '#646970', fontSize: '12px' } }>
													{ preset.description }
												</span>
											</Stack>
											<Stack direction="row" align="center" gap="sm">
												<ToggleControl
													label=""
													checked={ preset.is_active }
													disabled={ togglingSlug === preset.slug }
													onChange={ () => handleTogglePreset( preset.slug ) }
												/>
											</Stack>
										</Stack>
									) ) }
								</Stack>
							</Stack>
						</Tabs.Panel>

						<Tabs.Panel value="custom">
							<Stack direction="column" gap="lg" style={ { marginTop: '16px' } }>
								{ notice && (
									<Notice status={ notice.type } onRemove={ () => setNotice( null ) }>
										{ notice.message }
									</Notice>
								) }

								{ customView === 'list' ? (
									<>
										<Stack direction="column" gap="xs">
											<Stack direction="row" justify="space-between" align="center">
												<Text variant="heading-md" as="h3">
													{ __( 'Custom Providers', 'dp-ai-providers' ) }
												</Text>
												<Button variant="minimal" tone="brand" size="small" onClick={ () => { resetForm(); setCustomView( 'add' ); } }>
													<Button.Icon icon={ plus } />
													{ __( 'Add Provider', 'dp-ai-providers' ) }
												</Button>
											</Stack>
											<Text variant="body-md">
												{ __( 'Manage your custom OpenAI-compatible providers.', 'dp-ai-providers' ) }
											</Text>
										</Stack>
										{ providers.length === 0 ? (
											<EmptyState.Root style={ { padding: '64px 0', textAlign: 'center', width: '100%', maxWidth: '360px', margin: '0 auto' } }>
												<EmptyState.Visual>
													<EmptyState.Icon icon={ plugins } />
												</EmptyState.Visual>
												<EmptyState.Title>
													{ __( 'No Custom Providers', 'dp-ai-providers' ) }
												</EmptyState.Title>
												<EmptyState.Description>
													{ __( 'Add custom OpenAI-compatible provider endpoints to expand your available AI services.', 'dp-ai-providers' ) }
												</EmptyState.Description>
												<EmptyState.Actions>
													<Button variant="solid" tone="brand" onClick={ () => { resetForm(); setCustomView( 'add' ); } }>
														{ __( 'Add Provider', 'dp-ai-providers' ) }
													</Button>
												</EmptyState.Actions>
											</EmptyState.Root>
										) : (
											<Stack direction="column" gap="md" role="list">
												{ providers.map( ( provider ) => (
													<Stack direction="row"
														key={ provider.slug }
														gap="md"
														role="listitem"
														align="center"
													>
														{ provider.logo_url ? (
															<img
																src={ provider.logo_url }
																alt=""
																width={ 40 }
																height={ 40 }
																style={ { flexShrink: 0 } }
															/>
														) : (
															<DefaultConnectorLogo />
														) }
														<Stack direction="column" style={ { flex: 1 } }>
															<strong>{ provider.name }</strong>
															<span style={ { color: '#646970', fontSize: '12px' } }>
																{ provider.base_url }
															</span>
														</Stack>
														<Stack direction="row">
															<IconButton variant="minimal" tone="neutral" icon={ pencil } label={ __( 'Edit', 'dp-ai-providers' ) } onClick={ () => beginEdit( provider ) } />
															<IconButton variant="minimal" tone="neutral" icon={ trash } label={ __( 'Delete', 'dp-ai-providers' ) } loading={ deletingSlug === provider.slug } onClick={ () => executeDelete( provider ) } style={ { color: 'var(--wpds-color-text-destructive, #cc1818)' } } />
														</Stack>
													</Stack>
												) ) }
											</Stack>
										) }
									</>
								) : (
									<>
										<Stack direction="column" gap="xs">
											<Stack direction="row" justify="flex-start" gap="sm" align="center">
												<IconButton variant="minimal" tone="neutral" size="small" icon={ chevronLeft } label={ __( 'Back', 'dp-ai-providers' ) } onClick={ resetForm } />
												<Text variant="heading-md" as="h3">
													{ editingSlug
														? __( 'Edit Custom Provider', 'dp-ai-providers' )
														: __( 'Add Custom Provider', 'dp-ai-providers' ) }
												</Text>
											</Stack>
											<Text variant="body-md">
												{ __( 'Configure the connection details for your custom provider.', 'dp-ai-providers' ) }
											</Text>
										</Stack>
										<Stack direction="column" gap="md">
											<TextControl
												label={
													<>
														{ __( 'Name', 'dp-ai-providers' ) }
														<span style={ { color: 'var(--wpds-color-text-destructive, #cc1818)', marginLeft: '4px' } }>*</span>
													</>
												}
												value={ draft.name }
												onChange={ ( value ) =>
													setDraft( { ...draft, name: value } )
												}
												placeholder="e.g. My Private GPT"
												help={
													errors.name ? (
														<span style={ { color: 'var(--wpds-color-text-destructive, #cc1818)', fontSize: '12px' } }>
															{ errors.name }
														</span>
													) : null
												}
											/>
											<TextControl
												label={
													<>
														{ __( 'Slug', 'dp-ai-providers' ) }
														<span style={ { color: 'var(--wpds-color-text-destructive, #cc1818)', marginLeft: '4px' } }>*</span>
													</>
												}
												value={ draft.slug }
												onChange={ ( value ) =>
													setDraft( { ...draft, slug: value } )
												}
												placeholder="e.g. private-gpt"
												help={
													errors.slug ? (
														<span style={ { color: 'var(--wpds-color-text-destructive, #cc1818)', fontSize: '12px' } }>
															{ errors.slug }
														</span>
													) : null
												}
											/>
											<TextControl
												label={
													<>
														{ __( 'Base URL', 'dp-ai-providers' ) }
														<span style={ { color: 'var(--wpds-color-text-destructive, #cc1818)', marginLeft: '4px' } }>*</span>
													</>
												}
												value={ draft.base_url }
												onChange={ ( value ) =>
													setDraft( { ...draft, base_url: value } )
												}
												placeholder="https://api.openai.com/v1"
												help={
													errors.base_url ? (
														<span style={ { color: 'var(--wpds-color-text-destructive, #cc1818)', fontSize: '12px' } }>
															{ errors.base_url }
														</span>
													) : null
												}
											/>
											<TextControl
												label={ __( 'API Key URL', 'dp-ai-providers' ) }
												value={ draft.api_key_url }
												onChange={ ( value ) =>
													setDraft( { ...draft, api_key_url: value } )
												}
												placeholder="https://platform.openai.com/api-keys"
												help={
													errors.api_key_url ? (
														<span style={ { color: 'var(--wpds-color-text-destructive, #cc1818)', fontSize: '12px' } }>
															{ errors.api_key_url }
														</span>
													) : null
												}
											/>

										</Stack>
										<Stack direction="row" justify="flex-start" align="center" style={ { marginTop: '16px' } }>
											<Button variant="solid" tone="brand" onClick={ handleSave } loading={ isSaving }>
												{ __( 'Save', 'dp-ai-providers' ) }
											</Button>
										</Stack>
									</>
								) }
							</Stack>
						</Tabs.Panel>
					</Tabs.Root>
				</Drawer.Content>
				<Drawer.Footer>
					<Drawer.Action variant="outline" tone="brand">
						{ __( 'Cancel', 'dp-ai-providers' ) }
					</Drawer.Action>
				</Drawer.Footer>
			</Drawer.Popup>
		</Drawer.Root>
	);
};

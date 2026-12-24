import {
	Notice,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { chevronLeft, pencil, plus, trash, plugins } from '@wordpress/icons';
import { Button, Drawer, EmptyState, IconButton, Stack, Tabs, Text } from '@wordpress/ui';
import { useSelect, useDispatch } from '@wordpress/data';
import { CustomProvider, ProviderDraft } from './types';
import { getPresetProvidersFromModule } from './preset-loader';
import { DefaultConnectorLogo } from './default-connector-logo';
import { registerConnector, unregisterConnector } from './core-bindings';
import { PresetConnectorCard } from './preset-connector-card';
import { CustomConnectorCard } from './custom-connector-card';

const PRESET_PROVIDERS = getPresetProvidersFromModule();
const MAX_CUSTOM_PROVIDERS = 10;

const emptyDraft: ProviderDraft = {
	name: '',
	slug: '',
	base_url: '',
	api_key_url: '',
};

const toSlug = ( value: string ): string =>
	value
		.toLowerCase()
		.trim()
		.replace( /[^a-z0-9]+/g, '-' )
		.replace( /^-+|-+$/g, '' );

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

	let customProvidersOption: CustomProvider[] = [];
	if ( typeof customProvidersRaw === 'string' ) {
		try {
			const parsed = JSON.parse( customProvidersRaw );
			customProvidersOption = Array.isArray( parsed ) ? parsed : [];
		} catch {}
	} else if ( Array.isArray( customProvidersRaw ) ) {
		customProvidersOption = customProvidersRaw;
	}

	const providers = customProvidersOption;
	const isAtCustomLimit = providers.length >= MAX_CUSTOM_PROVIDERS;
	const [ draft, setDraft ] = useState< ProviderDraft >( emptyDraft );
	const [ editingSlug, setEditingSlug ] = useState< string | null >( null );
	const [ slugManuallyEdited, setSlugManuallyEdited ] = useState( false );

	const [ isSaving, setIsSaving ] = useState( false );
	const [ deletingSlug, setDeletingSlug ] = useState< string | null >( null );
	const [ confirmDeleteSlug, setConfirmDeleteSlug ] = useState< string | null >( null );
	const [ togglingSlug, setTogglingSlug ] = useState< string | null >( null );

	const [ testApiKey, setTestApiKey ] = useState( '' );
	const [ isTesting, setIsTesting ] = useState( false );
	const [ testResult, setTestResult ] = useState< { type: 'success' | 'error'; message: string } | null >( null );

	const mappedPresetProviders = PRESET_PROVIDERS.map( ( p ) => ( {
		...p,
		is_active: !! siteSettings?.[ `dp_ai_provider_${ p.slug }_is_active` ],
	} ) ).sort( ( a, b ) => a.name.localeCompare( b.name ) );

	const [ customView, setCustomView ] = useState< 'list' | 'add' >( 'list' );

	const [ notice, setNotice ] = useState< { type: 'error' | 'success'; message: string } | null >( null );
	const [ errors, setErrors ] = useState< Record< string, string > >( {} );

	const resetForm = () => {
		setDraft( emptyDraft );
		setEditingSlug( null );
		setSlugManuallyEdited( false );
		setConfirmDeleteSlug( null );
		setTestApiKey( '' );
		setTestResult( null );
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
		setTestApiKey( '' );
		setTestResult( null );
		setConfirmDeleteSlug( null );
		setEditingSlug( provider.slug );
		setSlugManuallyEdited( true );
		setDraft( {
			name: provider.name,
			slug: provider.slug,
			base_url: provider.base_url,
			api_key_url: provider.api_key_url || '',
		} );

		setCustomView( 'add' );
	};

	const validateBaseUrl = ( rawUrl: string ): string | null => {
		const trimmed = rawUrl.trim();
		const urlPattern = /^(https?:\/\/)/i;
		if ( ! trimmed ) {
			return __( 'Base URL is required.', 'dp-ai-providers' );
		}
		if ( ! urlPattern.test( trimmed ) ) {
			return __( 'Please enter a valid absolute URL starting with http:// or https://', 'dp-ai-providers' );
		}
		return null;
	};

	const validateForm = () => {
		const newErrors: Record< string, string > = {};
		const trimmedName = draft.name.trim();
		const trimmedSlug = draft.slug.trim();
		const trimmedBaseUrl = draft.base_url.trim();
		const trimmedApiKeyUrl = draft.api_key_url.trim();

		if ( ! trimmedName ) {
			newErrors.name = __( 'Provider name is required.', 'dp-ai-providers' );
		}

		if ( ! trimmedSlug ) {
			newErrors.slug = __( 'Slug is required.', 'dp-ai-providers' );
		} else if ( ! /^[a-z0-9][a-z0-9-_]*$/.test( trimmedSlug ) ) {
			newErrors.slug = __( 'Slug must start with a letter or number and contain only lowercase letters, numbers, hyphens, and underscores.', 'dp-ai-providers' );
		} else if ( providers.some( ( p ) => p.slug === trimmedSlug && p.slug !== editingSlug ) ) {
			newErrors.slug = __( 'A custom provider with this slug already exists.', 'dp-ai-providers' );
		}

		const baseUrlError = validateBaseUrl( trimmedBaseUrl );
		if ( baseUrlError ) {
			newErrors.base_url = baseUrlError;
		}

		const urlPattern = /^(https?:\/\/)/i;
		if ( trimmedApiKeyUrl && ! urlPattern.test( trimmedApiKeyUrl ) ) {
			newErrors.api_key_url = __( 'Please enter a valid absolute URL starting with http:// or https://', 'dp-ai-providers' );
		}

		if ( ! editingSlug && isAtCustomLimit ) {
			setNotice( {
				type: 'error',
				message: sprintf(
					__( 'You can add up to %d custom providers.', 'dp-ai-providers' ),
					MAX_CUSTOM_PROVIDERS
				),
			} );
			setErrors( newErrors );
			return false;
		}

		setErrors( newErrors );
		return Object.keys( newErrors ).length === 0;
	};

	const handleTestConnection = async () => {
		setTestResult( null );
		const baseUrlError = validateBaseUrl( draft.base_url );
		if ( baseUrlError ) {
			setErrors( ( prev ) => ( { ...prev, base_url: baseUrlError } ) );
			return;
		}

		setErrors( ( prev ) => {
			if ( ! prev.base_url ) {
				return prev;
			}
			const next = { ...prev };
			delete next.base_url;
			return next;
		} );

		setIsTesting( true );
		try {
			const response = await apiFetch< { success: boolean; message?: string } >( {
				path: '/dp-ai/v1/test-connection',
				method: 'POST',
				data: {
					base_url: draft.base_url.trim(),
					api_key: testApiKey.trim(),
				},
			} );

			if ( response.success ) {
				setTestResult( {
					type: 'success',
					message: __( 'Connection succeeded. Endpoint responded to /models.', 'dp-ai-providers' ),
				} );
			} else {
				setTestResult( {
					type: 'error',
					message: response.message || __( 'Connection failed.', 'dp-ai-providers' ),
				} );
			}
		} catch ( error: any ) {
			setTestResult( {
				type: 'error',
				message: error?.message || __( 'Connection failed.', 'dp-ai-providers' ),
			} );
		} finally {
			setIsTesting( false );
		}
	};

	const handleSave = async () => {
		setNotice( null );
		if ( ! validateForm() ) {
			return;
		}

		const trimmedName = draft.name.trim();
		const trimmedSlug = draft.slug.trim();
		const trimmedBaseUrl = draft.base_url.trim();
		const trimmedApiKeyUrl = draft.api_key_url.trim();

		setIsSaving( true );
		try {
			let newProviders: any[] = [ ...customProvidersOption ];
			const existingProvider = editingSlug
				? newProviders.find( ( p ) => p.slug === editingSlug )
				: null;
			const id = existingProvider?.id || Math.random().toString( 36 ).substring( 2, 9 );

			const providerDataToStore = {
				name: trimmedName,
				slug: trimmedSlug,
				base_url: trimmedBaseUrl,
				api_key_url: trimmedApiKeyUrl,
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
			if ( editingSlug && editingSlug !== trimmedSlug ) {
				unregisterConnector( `dp-custom-${ editingSlug }` );
			}

			registerConnector( `dp-custom-${ trimmedSlug }`, {
				name: trimmedName,
				description: __( 'Custom OpenAI-compatible provider.', 'dp-ai-providers' ),
				logo: <DefaultConnectorLogo />,
				authentication: {
					method: 'api_key',
					settingName: `connectors_ai_dp_custom_${ trimmedSlug.replace( /-/g, '_' ) }_api_key`,
				},
				render: ( props: any ) => (
					<CustomConnectorCard { ...props } slug={ trimmedSlug } />
				),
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
			const newProviders = customProvidersOption.filter( ( p ) => p.slug !== provider.slug );
			await saveEntityRecord( 'root', 'site', {
				dp_ai_custom_providers: newProviders,
			}, { throwOnError: true } );

			// Unregister the connector immediately after deletion.
			unregisterConnector( `dp-custom-${ provider.slug }` );
			setConfirmDeleteSlug( null );

			const wpData = ( window as any ).wp?.data;
			if ( wpData ) {
				wpData.dispatch( 'core/notices' )?.createSuccessNotice(
					sprintf( __( '%s deleted.', 'dp-ai-providers' ), provider.name ),
					{ type: 'snackbar' }
				);
			} else {
				setNotice( {
					type: 'success',
					message: sprintf( __( '%s deleted.', 'dp-ai-providers' ), provider.name ),
				} );
			}
		} catch ( error: any ) {
			setNotice( { type: 'error', message: error.message || __( 'An error occurred while deleting.', 'dp-ai-providers' ) } );
		} finally {
			setDeletingSlug( null );
		}
	};

	const handleTogglePreset = async ( slug: string ) => {
		setTogglingSlug( slug );
		setNotice( null );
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
					),
				} );
			} else {
				unregisterConnector( slug );
			}
		} catch ( error: any ) {
			const message = error?.message || __( 'An error occurred while toggling the preset.', 'dp-ai-providers' );
			const wpData = ( window as any ).wp?.data;
			if ( wpData?.dispatch( 'core/notices' )?.createErrorNotice ) {
				wpData.dispatch( 'core/notices' ).createErrorNotice( message, { type: 'snackbar' } );
			} else {
				setNotice( { type: 'error', message } );
			}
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
								{ notice && (
									<Notice status={ notice.type } onRemove={ () => setNotice( null ) }>
										{ notice.message }
									</Notice>
								) }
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
										<Stack
											direction="row"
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
													label={ sprintf( __( 'Enable %s', 'dp-ai-providers' ), preset.name ) }
													hideLabelFromVision
													__nextHasNoMarginBottom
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
												<Stack direction="row" align="center" gap="sm">
													{ providers.length > 0 && (
														<span style={ { color: '#646970', fontSize: '12px' } }>
															{ sprintf( '%d / %d', providers.length, MAX_CUSTOM_PROVIDERS ) }
														</span>
													) }
													<Button
														variant="minimal"
														tone="brand"
														size="small"
														disabled={ isAtCustomLimit }
														onClick={ () => {
															resetForm();
															setCustomView( 'add' );
														} }
													>
														<Button.Icon icon={ plus } />
														{ __( 'Add Provider', 'dp-ai-providers' ) }
													</Button>
												</Stack>
											</Stack>
											<Text variant="body-md">
												{ __( 'Manage up to 10 custom OpenAI-compatible providers.', 'dp-ai-providers' ) }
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
												{ providers.map( ( provider ) => {
													const isConfirming = confirmDeleteSlug === provider.slug;
													return (
														<Stack
															direction="row"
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
															<Stack direction="row" gap="xs" align="center">
																{ isConfirming ? (
																	<>
																		<Button
																			variant="outline"
																			size="small"
																			disabled={ deletingSlug === provider.slug }
																			onClick={ () => setConfirmDeleteSlug( null ) }
																		>
																			{ __( 'Cancel', 'dp-ai-providers' ) }
																		</Button>
																		<Button
																			variant="solid"
																			tone="neutral"
																			size="small"
																			loading={ deletingSlug === provider.slug }
																			onClick={ () => executeDelete( provider ) }
																			style={ { backgroundColor: 'var(--wpds-color-text-destructive, #cc1818)', color: '#fff' } }
																		>
																			{ __( 'Confirm', 'dp-ai-providers' ) }
																		</Button>
																	</>
																) : (
																	<>
																		<IconButton
																			variant="minimal"
																			tone="neutral"
																			icon={ pencil }
																			label={ __( 'Edit', 'dp-ai-providers' ) }
																			onClick={ () => beginEdit( provider ) }
																		/>
																		<IconButton
																			variant="minimal"
																			tone="neutral"
																			icon={ trash }
																			label={ __( 'Delete', 'dp-ai-providers' ) }
																			onClick={ () => setConfirmDeleteSlug( provider.slug ) }
																			style={ { color: 'var(--wpds-color-text-destructive, #cc1818)' } }
																		/>
																	</>
																) }
															</Stack>
														</Stack>
													);
												} ) }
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
												__nextHasNoMarginBottom
												label={
													<>
														{ __( 'Name', 'dp-ai-providers' ) }
														<span style={ { color: 'var(--wpds-color-text-destructive, #cc1818)', marginLeft: '4px' } }>*</span>
													</>
												}
												value={ draft.name }
												onChange={ ( value ) => {
													const nextSlug = ! editingSlug && ! slugManuallyEdited ? toSlug( value ) : undefined;
													setDraft( ( prev ) => ( {
														...prev,
														name: value,
														slug: nextSlug !== undefined ? nextSlug : prev.slug,
													} ) );
													setErrors( ( prev ) => {
														if ( ! prev.name && ! ( nextSlug !== undefined && prev.slug ) ) {
															return prev;
														}
														const next = { ...prev };
														delete next.name;
														if ( nextSlug !== undefined ) {
															delete next.slug;
														}
														return next;
													} );
												} }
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
												__nextHasNoMarginBottom
												label={
													<>
														{ __( 'Slug', 'dp-ai-providers' ) }
														<span style={ { color: 'var(--wpds-color-text-destructive, #cc1818)', marginLeft: '4px' } }>*</span>
													</>
												}
												value={ draft.slug }
												onChange={ ( value ) => {
													setSlugManuallyEdited( true );
													setDraft( ( prev ) => ( { ...prev, slug: value } ) );
													setErrors( ( prev ) => {
														if ( ! prev.slug ) {
															return prev;
														}
														const next = { ...prev };
														delete next.slug;
														return next;
													} );
												} }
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
												__nextHasNoMarginBottom
												label={
													<>
														{ __( 'Base URL', 'dp-ai-providers' ) }
														<span style={ { color: 'var(--wpds-color-text-destructive, #cc1818)', marginLeft: '4px' } }>*</span>
													</>
												}
												value={ draft.base_url }
												onChange={ ( value ) => {
													setTestResult( null );
													setDraft( ( prev ) => ( { ...prev, base_url: value } ) );
												} }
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
												__nextHasNoMarginBottom
												label={ __( 'API Key URL', 'dp-ai-providers' ) }
												value={ draft.api_key_url }
												onChange={ ( value ) =>
													setDraft( ( prev ) => ( { ...prev, api_key_url: value } ) )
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
											<TextControl
												__nextHasNoMarginBottom
												type="password"
												label={ __( 'Test API Key (optional, not saved here)', 'dp-ai-providers' ) }
												value={ testApiKey }
												onChange={ ( value ) => {
													setTestResult( null );
													setTestApiKey( value );
												} }
												placeholder="sk-…"
												help={ __( 'Used only to test /models before saving. Configure the permanent API key on the connector card after saving.', 'dp-ai-providers' ) }
											/>
											{ testResult && (
												<Notice status={ testResult.type } onRemove={ () => setTestResult( null ) }>
													{ testResult.message }
												</Notice>
											) }
										</Stack>
										<Stack direction="row" justify="flex-start" align="center" gap="sm" style={ { marginTop: '16px' } }>
											<Button variant="solid" tone="brand" onClick={ handleSave } loading={ isSaving }>
												{ __( 'Save', 'dp-ai-providers' ) }
											</Button>
											<Button
												variant="outline"
												onClick={ handleTestConnection }
												loading={ isTesting }
												disabled={ isSaving }
											>
												{ __( 'Test Connection', 'dp-ai-providers' ) }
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

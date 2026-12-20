export let registerConnector: any = null;
export let unregisterConnector: any = null;
export let ConnectorItem: any = null;
export let DefaultConnectorSettings: any = null;

export const setCoreBindings = ( bindings: {
	registerConnector: any;
	unregisterConnector: any;
	ConnectorItem: any;
	DefaultConnectorSettings: any;
} ) => {
	registerConnector = bindings.registerConnector;
	unregisterConnector = bindings.unregisterConnector;
	ConnectorItem = bindings.ConnectorItem;
	DefaultConnectorSettings = bindings.DefaultConnectorSettings;
};

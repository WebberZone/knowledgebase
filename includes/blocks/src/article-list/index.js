import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Disabled,
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';

const modes = [
	{ value: 'recent', label: __( 'Recent Articles', 'knowledgebase' ) },
	{ value: 'popular', label: __( 'Popular Articles', 'knowledgebase' ) },
];

registerBlockType( metadata.name, {
	...metadata,
	variations: modes.map( ( { value, label } ) => ( {
		name: value,
		title: label,
		attributes: { mode: value },
		isActive: [ 'mode' ],
		isDefault: value === 'recent',
		scope: [ 'inserter' ],
	} ) ),
	edit( { attributes, setAttributes } ) {
		return (
			<div { ...useBlockProps() }>
				<InspectorControls>
					<PanelBody title={ __( 'Article List Settings', 'knowledgebase' ) }>
						<SelectControl
							label={ __( 'Display', 'knowledgebase' ) }
							value={ attributes.mode }
							options={ modes }
							onChange={ ( mode ) => setAttributes( { mode } ) }
							help={ attributes.mode === 'popular' ? __( 'Uses Top 10 view counts when available. Otherwise shows recent articles.', 'knowledgebase' ) : undefined }
						/>
						<RangeControl
							label={ __( 'Number of articles', 'knowledgebase' ) }
							min={ 1 }
							max={ 20 }
							value={ attributes.limit }
							onChange={ ( limit ) => setAttributes( { limit } ) }
						/>
						<ToggleControl
							label={ __( 'Show heading', 'knowledgebase' ) }
							checked={ attributes.showHeading }
							onChange={ ( showHeading ) => setAttributes( { showHeading } ) }
						/>
						{ attributes.showHeading && (
							<TextControl
								label={ __( 'Title (optional)', 'knowledgebase' ) }
								value={ attributes.title }
								onChange={ ( title ) => setAttributes( { title } ) }
							/>
						) }
						<ToggleControl
							label={ __( 'Show excerpts', 'knowledgebase' ) }
							checked={ attributes.showExcerpt }
							onChange={ ( showExcerpt ) => setAttributes( { showExcerpt } ) }
						/>
					</PanelBody>
				</InspectorControls>
				<Disabled>
					<ServerSideRender block={ metadata.name } attributes={ attributes } />
				</Disabled>
			</div>
		);
	},
} );

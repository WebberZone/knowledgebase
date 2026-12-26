import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Disabled,
	Notice,
	PanelBody,
	RangeControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

export function articleListEdit( blockName ) {
	const popular = blockName === 'knowledgebase/popular-articles';
	const emptyPreview = popular ? () => (
		<Notice status="info" isDismissible={ false }>
			{ __( 'Popular Articles requires Top 10 and recorded article views.', 'knowledgebase' ) }
		</Notice>
	) : undefined;

	return function ArticleListEdit( { attributes, setAttributes } ) {
		return (
			<div { ...useBlockProps() }>
				<InspectorControls>
					<PanelBody title={ __( 'Article List Settings', 'knowledgebase' ) }>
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
					<ServerSideRender block={ blockName } attributes={ attributes } EmptyResponsePlaceholder={ emptyPreview } />
				</Disabled>
			</div>
		);
	};
}

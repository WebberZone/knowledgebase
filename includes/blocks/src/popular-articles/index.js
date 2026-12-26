import { registerBlockType } from '@wordpress/blocks';
import { articleListEdit } from '../components/article-list-edit';
import metadata from './block.json';

registerBlockType( metadata.name, {
	...metadata,
	edit: articleListEdit( metadata.name ),
} );

/**
 * 最新消息（編輯器預覽）：與 inc/news.php 的 chln_news_item() 相同的結構，資料來自 WordPress 文章 REST API。
 */
import { useEntityRecords } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';
import { Icon } from './icons';
import { useEditingLang } from './lang';

/** 最新幾則已發布的文章（正在編輯的語言）。 */
export function useNews( perPage ) {
	const lang = useEditingLang();
	const { records } = useEntityRecords( 'postType', 'post', {
		per_page: perPage,
		chln_lang: lang,
		status: 'publish',
		_fields: 'id,date,title,excerpt',
	} );
	return records || [];
}

/** 2026-10-22T… → 2026.10.22 */
const formatDate = ( date ) => ( date || '' ).slice( 0, 10 ).replaceAll( '-', '.' );

const plain = ( html ) => decodeEntities( ( html || '' ).replace( /<[^>]+>/g, '' ) ).trim();

export function NewsItem( { post, excerpt } ) {
	const summary = excerpt ? plain( post.excerpt?.rendered ) : '';
	return (
		<li className="news-item">
			<a className="news-link" href="/">
				<time className="news-date has-en-font-family" dateTime={ ( post.date || '' ).slice( 0, 10 ) }>
					{ formatDate( post.date ) }
				</time>
				<span className="news-body">
					<span className="news-title">{ plain( post.title?.rendered ) }</span>
					{ summary && <span className="news-excerpt">{ summary }</span> }
				</span>
				<Icon name="arrow-forward" className="news-arrow" />
			</a>
		</li>
	);
}

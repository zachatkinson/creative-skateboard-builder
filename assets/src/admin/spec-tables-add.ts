/**
 * Spec tables' Add chart, in a modal (docs/research/admin-styling-2026.md, Must 3; D-1021). The header's Add chart is a
 * link to the form that adds a chart, under the list, which is the page with no script. With one, the link becomes
 * the header's filled button, the form is hidden, and the button opens `@wordpress/components`' Modal, core's own
 * script: the maker's name, as the server described it for the admin kit, with Add chart and Cancel. Add chart writes
 * the name into the server's own control and sends the server's own form, with its nonce, as with no script; the
 * browser holds a name left empty, and the server decides the rest. The Modal takes focus to the name as it opens,
 * closes on Escape, and gives focus back to the button.
 *
 * A form the server refused stays shown, with the kit's summary of what to change, and the header keeps its link to
 * it. Every word comes from the page.
 */
import { Button, Modal } from '@wordpress/components';
import { DataForm, type Field, type Form } from '@wordpress/dataviews';
import {
	createElement,
	createRoot,
	Fragment,
	useState,
	type FormEvent,
} from '@wordpress/element';
import {
	dataOf,
	fieldsOf,
	formOf,
	type Data,
	type Description,
} from './form/describe';
import { describe } from './form/mount';

/** What the modal is drawn from: the server's form and its words. */
export type Adding = {
	/** The header's link to the form. */
	link: HTMLAnchorElement;
	/** The part of the page with the form, its heading and the kit's mount. */
	section: HTMLElement;
	/** The server's form. */
	form: HTMLFormElement;
	/** The kit's mount in it, with the maker's name described. */
	kit: HTMLElement;
	/** The modal's title: the section's heading. */
	title: string;
	/** The form's own button, whose words the modal's takes. */
	submit: HTMLInputElement;
	/** The modal's Cancel. */
	cancel: string;
};

/**
 * The form the header's link goes to, with what the modal needs from it; null where any of it is missing, or where
 * the server refused what was sent, so the page stays as it is.
 *
 * @param page The page.
 */
export function addingOf( page: Document = document ): Adding | null {
	const link = page.querySelector< HTMLAnchorElement >(
		'.cbuild-header a.cbuild-header__action[href^="#"]'
	);
	const section =
		null === link
			? null
			: page.getElementById( link.getAttribute( 'href' )!.slice( 1 ) );
	const form = section?.querySelector( 'form' );
	const kit = form?.querySelector< HTMLElement >( '.cbuild-form' );
	const submit = form?.querySelector< HTMLInputElement >(
		'input[type="submit"]'
	);
	const heading = section?.querySelector( 'h2' );
	// A kit's mount is found only inside a form, which is found only inside the part of the page the link goes to.
	if (
		! kit ||
		! submit ||
		! heading ||
		null !== kit.querySelector( '.cbuild-form__summary' )
	) {
		return null;
	}
	return {
		link: link!,
		section: section!,
		form: form!,
		kit,
		title: String( heading.textContent ).trim(),
		submit,
		cancel: section!.dataset.cbuildCancel ?? '',
	};
}

/**
 * Sends the server's own form with the name typed in the modal: the same post, nonce and check as with no script.
 *
 * @param adding What the modal was drawn from.
 * @param data   The modal's data: each field's value by its id.
 * @param send   What sends the form: the browser's own, or a stand-in in the tests.
 */
export function add(
	adding: Adding,
	data: Data,
	send: ( form: HTMLFormElement, submitter: HTMLElement ) => void = (
		form,
		submitter
	) => form.requestSubmit( submitter )
): void {
	const { fields } = describe( adding.kit );
	for ( const field of fields ) {
		const control = adding.form.querySelector< HTMLInputElement >(
			`[name="${ field.name }"]`
		);
		if ( null !== control ) {
			control.value = String( data[ field.id ] ?? '' );
		}
	}
	send( adding.form, adding.submit );
}

/** What the modal is drawn with. */
type Modalled = {
	adding: Adding;
	fields: Field< Data >[];
	form: Form;
	data: Data;
	setData: ( data: Data ) => void;
	close: () => void;
};

/**
 * The modal's buttons: Cancel, then the form's own button's words.
 *
 * @param adding What the modal was drawn from.
 * @param close  What closes the modal.
 */
function buttons( adding: Adding, close: () => void ) {
	return createElement(
		'div',
		{ className: 'cbuild-form__list-buttons' },
		createElement(
			Button,
			{
				variant: 'tertiary',
				onClick: close,
				// A press keeps focus in the name, so an empty name is not checked as it loses it: the check's message
				// would push Cancel down from under the pointer, and the press would miss it (Firefox on a phone,
				// WordPress 7.0).
				onMouseDown: ( event: MouseEvent ) => event.preventDefault(),
			},
			adding.cancel
		),
		createElement(
			Button,
			{ variant: 'primary', type: 'submit' },
			adding.submit.value
		)
	);
}

/**
 * The modal: DataForm for the maker's name, in a small form of its own whose sending sends the server's.
 *
 * @param props What it is drawn with.
 */
function modal( props: Modalled ) {
	const { adding, fields, form, data, setData, close } = props;
	return createElement(
		Modal,
		{
			title: adding.title,
			size: 'small',
			focusOnMount: 'firstContentElement',
			onRequestClose: close,
		},
		createElement(
			'form',
			{
				// The kit's own class, so its rules for DataForm hold in the modal as in a form on the page.
				className: 'cbuild-header__modal cbuild-form__app',
				onSubmit: ( event: FormEvent< HTMLFormElement > ) => {
					event.preventDefault();
					add( adding, data );
				},
			},
			createElement( DataForm< Data >, {
				data,
				fields: fields as never,
				form,
				onChange: ( edits: Partial< Data > ) =>
					setData( { ...data, ...edits } as Data ),
			} ),
			buttons( adding, close )
		)
	);
}

/**
 * The header's Add chart button, and the modal it opens, which keeps what was typed while it is shut.
 *
 * @param adding      What the modal is drawn from.
 * @param description The maker's name, as the server described it.
 */
function adder( adding: Adding, description: Description ) {
	const fields = fieldsOf( description );
	const form = formOf( description );
	return function Add() {
		const [ open, setOpen ] = useState( false );
		const [ data, setData ] = useState< Data >( () =>
			dataOf( description )
		);
		const close = () => setOpen( false );
		return createElement(
			Fragment,
			null,
			createElement(
				Button,
				{
					variant: 'primary',
					className: 'cbuild-header__action',
					onClick: () => setOpen( true ),
				},
				String( adding.link.textContent ).trim()
			),
			open && modal( { adding, fields, form, data, setData, close } )
		);
	};
}

/**
 * Stands the header's button and the modal in front of the link and the form, and hides the form.
 *
 * @param page The page.
 * @return What gives the page back as it was.
 */
export function mountAdding( page: Document = document ): () => void {
	const adding = addingOf( page );
	if ( null === adding ) {
		return () => {};
	}
	const Add = adder( adding, describe( adding.kit ) );
	const box = page.createElement( 'span' );
	box.className = 'cbuild-header__add';
	adding.link.replaceWith( box );
	adding.section.hidden = true;
	const root = createRoot( box );
	root.render( createElement( Add ) );
	return () => {
		root.unmount();
		box.replaceWith( adding.link );
		adding.section.hidden = false;
	};
}

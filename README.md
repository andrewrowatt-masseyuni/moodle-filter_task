# Embed Task filter (filter_task)

A Moodle text filter that replaces `{task:Task name}` tokens with an inline,
fully interactive embed of a [mod_task](../../mod/task) activity from the
current course. All gating, capability and rendering logic lives in
mod_task; this filter only resolves the named Task and emits the same
placeholder the activity page uses, so the embed behaves identically to
visiting the activity directly.

## Requirements

- Moodle 4.5 (build 2024100700) or later, with [mod_task](../../mod/task)
  installed. Supported on Moodle 4.5 and 5.1.

## Installation

1. Install [mod_task](../../mod/task) first; this filter depends on it.
2. Copy the plugin into the `filter/task` directory of your Moodle site (or
   install the ZIP via *Site administration → Plugins → Install plugins*).
3. Log in as an administrator and complete the upgrade when prompted.
4. Enable the filter at *Site administration → Plugins → Filters → Manage
   filters* and set it to apply to content (and, if desired, headings).

## Usage

Add a token to any content processed by filters (a Label, Page, Book
chapter, section summary, and so on):

| Token | Result |
| --- | --- |
| `{task:Task name}` | An embedded copy of the named Task activity from the current course. |

The Task is matched by name (case-insensitive) against the Task activities
in the current course. If a user cannot see the matching activity, the token
is silently removed for them; if no match is found, users with permission to
manage activities see a notice naming the missing Task, while everyone else
sees nothing.

## Capabilities

This filter defines no capabilities of its own; visibility and posting are
governed entirely by the [mod_task](../../mod/task) capabilities
(`mod/task:view`, `mod/task:respond`, `mod/task:viewallresponses`,
`mod/task:manageresponses`).

## Privacy

This filter does not store any personal data.

## License

Copyright 2026 Andrew Rowatt <A.J.Rowatt@massey.ac.nz>

Licensed under the GNU GPL v3 or later. See [LICENSE](LICENSE).

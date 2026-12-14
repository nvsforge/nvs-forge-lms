# NVS Forge Learning for WooCommerce

Build courses with WordPress pages, enroll students through WooCommerce, and let them track their progress in **My Account**.

[Try the live demo](https://nvsforge.com/live-demo/) · [Read the documentation](https://nvsforge.com/documentation/) · [Visit NVS Forge](https://nvsforge.com/)

## How Forge LMS works

A course is a parent WordPress page. Its child pages are lessons. Connect the course to a WooCommerce product, and a qualifying order gives the student access. Set the product price to zero to offer a free course.

Students open **My Account → My Courses** to find their courses, navigate lessons, and mark them complete. They can review graded quiz attempts under **My Results**.

| Teaching task | What the free plugin provides |
| --- | --- |
| Organize a course | Native WordPress pages and an optional lesson navigation sidebar |
| Give students practice | Interactive exercises that students can repeat without a grade |
| Assess learning | Graded quizzes with saved results and an optional one-question-at-a-time view |
| Add listening activities | Browser-generated narration and two-speaker dialogue |
| Manage students | Student records in WordPress and configurable email notifications |

In version 1.2.29, students mark lessons complete manually, even after passing a quiz.

## Installation

Requires **WordPress 6.2+**, **PHP 7.4+**, and an active **WooCommerce** installation.

### From a plugin ZIP

1. Install and activate WooCommerce.
2. In WordPress, open **Plugins → Add New → Upload Plugin**.
3. Select the Forge LMS plugin ZIP, click **Install Now**, and activate the plugin.

### From GitHub

From the WordPress installation directory, run the following command.

```sh
git clone https://github.com/nvsforge/nvs-forge-lms.git wp-content/plugins/nvs-forge-lms
```

Activate **NVS Forge Learning for WooCommerce** under **Plugins**. The repository includes the editable PHP, JavaScript, and CSS files. No build step is required.

## Set up your first course

1. Publish a parent page for the course and add a child page for each lesson.
2. Open a lesson in the block editor. Add a practice exercise or select a published quiz.
3. Create a WooCommerce product and set its price.
4. Under **NVS Forge Learning**, open **Course Access** to connect the product to the course. Configure **Course Progress** for your lessons.
5. Check that students can create an account at checkout. Place a test order with a non-administrator account and verify that the course appears in **My Account → My Courses**.

> [!IMPORTANT]
> Before selling a course, test access as a signed-out visitor and as a student who has not enrolled. Check direct media links, cached pages, previews, feeds, and REST API responses separately. Deactivating Forge LMS disables its access controls.

## Languages and audio

The interface is available in English and includes translations for Brazilian Portuguese, French, German, Italian, and Spanish. Translation coverage varies.

Audio activities use browser speech synthesis without a separate API key. Available voices depend on the device and browser. Some voices may send text to a speech provider for processing.

## Data and privacy

WordPress stores lesson progress and quiz results in its database. WooCommerce order records determine enrollment.

Optional usage reporting is off by default. Administrators can manage it under **NVS Forge Learning → Settings → General**. Reports include the site URL, plugin version, and Pro installation, activation, and version details. They exclude student data and PHP errors.

See the [plugin readme](readme.txt) for reporting triggers, newsletter consent, and service details, or read the [NVS Forge privacy policy](https://nvsforge.com/privacy-policy/).

## Forge LMS Pro

The optional Pro extension adds completion certificates with public verification, advanced progression and assessment settings, appearance controls, and CSV import and export. The free plugin works independently of Pro.

[Explore NVS Forge products](https://nvsforge.com/)

## License

NVS Forge Learning for WooCommerce is licensed under the GNU General Public License, version 2 or later (`GPL-2.0-or-later`). See [LICENSE.txt](LICENSE.txt).

Developed by [NVS Forge](https://nvsforge.com/).

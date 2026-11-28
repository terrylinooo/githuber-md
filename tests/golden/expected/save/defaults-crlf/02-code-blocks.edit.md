Fenced with language:

```php
<?php
echo "Hello <b>World</b> & 'friends'";
$a = $b ?? 'c';
// HTML entity: &#039; & `
$path = "C:\\Users\\name\\file";
```

Fenced with tildes:

~~~javascript
const a = `template ${literal}`;
if (a < 1 && b > 2) { console.log("x"); }
~~~

Fenced without language:

```
plain <div>text</div>
  indented line
```

Indented code block:

    function indented() {
        return '<p>not html</p>';
    }

Code block containing a shortcode:

```html
[gallery ids="1,2,3"]
<script>alert('x')</script>
```

Code block with backticks inside:

````markdown
```js
nested();
```
````

Tab-indented fence:

	```bash
	echo "tab"
	```

Trailing paragraph.

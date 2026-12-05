Fenced with language:

```php
&lt;?php
echo &quot;Hello &lt;b&gt;World&lt;/b&gt; &amp; &#039;friends&#039;&quot;;
$a = $b ?? &#039;c&#039;;
// HTML entity: _!_!_039; &amp; _!_!_x60;
$path = &quot;C:\\Users\\name\\file&quot;;
```

Fenced with tildes:

~~~javascript
const a = &#x60;template ${literal}&#x60;;
if (a &lt; 1 &amp;&amp; b &gt; 2) { console.log(&quot;x&quot;); }
~~~

Fenced without language:

```
plain &lt;div&gt;text&lt;/div&gt;
  indented line
```

Indented code block:

    function indented() {
        return '<p>not html</p>';
    }

Code block containing a shortcode:

```html
[gallery ids=&quot;1,2,3&quot;]
&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;
```

Code block with backticks inside:

````markdown
&#x60;&#x60;&#x60;js
nested();
&#x60;&#x60;&#x60;
````

Tab-indented fence:

	```bash
	echo &quot;tab&quot;
	```

Trailing paragraph.

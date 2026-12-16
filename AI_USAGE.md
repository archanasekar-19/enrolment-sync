# AI Usage

## How I Used AI

I used Claude as a development assistant throughout the challenge, while driving the technical decisions and implementation.

- **Understanding the requirements:** Used AI to clarify the challenge requirements and identify the key implementation expectations.
- **Architecture & Planning:** Defined the overall architecture, technical approach, project structure, and test cases. Used AI to refine the implementation plan and break the work into manageable phases.
- **Implementation:** Used AI assistance to develop individual components and functions based on the architecture and approach I defined. Reviewed the generated suggestions, integrated them, and made necessary changes to ensure they aligned with the requirements.
- **Testing & Validation:** Defined the test scenarios and validated the implementation by running tests, checking outputs, and handling edge cases.
- **Debugging:** Used AI to investigate errors and explore possible solutions. Verified suggestions against actual test results rather than accepting them without validation.
- **Documentation:** Used AI assistance to organize technical decisions and implementation notes into `DECISIONS.md` and `README.md`.

## Where AI Was Wrong

**A failing concurrency test.** After adding the MCP server, the test that runs two imports simultaneously started failing because one process's output was not valid JSON.

- Its first explanation (a warning from our code) was incorrect.
- Its second guess (an environment variable) was also incorrect. A small probe script helped rule it out.
- **How I found the real cause:** I modified the test to print the actual output on failure. This revealed a PHP warning: `Failed to set memory limit to 0 bytes`, printed before the JSON. Running `cat -A` on the settings file inside the container revealed `memory_limit =` with no value. The value had been accidentally lost while manually editing `php.ini`.
- Nothing else broke because PHP silently fell back to its default of 128M. Only tests comparing exact CLI output caught the issue.

**Lesson:** AI suggestions need to be validated against actual evidence. Debugging requires understanding the runtime environment and verifying configuration inside the container, not just in the editor.

## Smaller Things I Corrected

- AI suggested a test script before the corresponding method was implemented.
- Some steps assumed a `typecheck` script existed, which the Vite template did not include.
- One test could hang because two processes wrote to pipes while one held a lock. I changed the approach to use temporary files.
- The UI initially loaded its font from Google Fonts. I bundled the font locally to ensure the application works offline.
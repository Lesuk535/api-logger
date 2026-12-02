import { act, render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { afterEach, describe, expect, it } from "vitest";
import { useTheme } from "./theme";
import { ThemeProvider } from "./theme-context";

function Toggle() {
  const { theme, toggleTheme } = useTheme();

  return <button onClick={toggleTheme}>{theme}</button>;
}

describe("ThemeProvider", () => {
  afterEach(() => {
    localStorage.clear();
    document.documentElement.classList.remove("dark");
  });

  it("starts from the stored mode", () => {
    localStorage.setItem("theme-mode", "dark");

    render(
      <ThemeProvider>
        <Toggle />
      </ThemeProvider>,
    );

    expect(screen.getByRole("button")).toHaveTextContent("dark");
    expect(document.documentElement).toHaveClass("dark");
  });

  it("toggles and remembers the choice", async () => {
    render(
      <ThemeProvider>
        <Toggle />
      </ThemeProvider>,
    );

    await act(() => userEvent.click(screen.getByRole("button")));

    expect(screen.getByRole("button")).toHaveTextContent("dark");
    expect(document.documentElement).toHaveClass("dark");
    expect(localStorage.getItem("theme-mode")).toBe("dark");
  });
});
